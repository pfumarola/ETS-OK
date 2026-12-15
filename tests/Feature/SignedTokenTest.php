<?php

use App\Models\EmailTemplate;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Role;
use App\Models\User;
use App\Services\SignedTokenService;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->withoutVite();
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    config(['member-invite.expiry_days' => 7]);
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
    $this->seed(\Database\Seeders\EmailTemplatesSeeder::class);
});

function signedTokenMember(array $attrs = []): Member
{
    return Member::factory()->create(array_merge([
        'member_type_id' => MemberType::first()->id,
        'email' => 'tesserato@example.test',
        'stato' => 'attivo',
    ], $attrs));
}

function staffUser(string $role = 'admin'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', $role)->first());

    return $user;
}

function sentMessages(): array
{
    return iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
}

// --- Servizio ---

test('a token issued for a member verifies with the member', function () {
    $member = signedTokenMember();
    $service = app(SignedTokenService::class);

    $result = $service->verify($service->issue($member));

    expect($result['valid'])->toBeTrue()
        ->and($result['member']->id)->toBe($member->id)
        ->and($result['expires_at']->diffInDays($result['issued_at'], true))->toEqual(7.0);
});

test('the token is url safe', function () {
    $token = app(SignedTokenService::class)->issue(signedTokenMember());

    expect($token)->toMatch('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/');
});

test('a tampered token is rejected', function () {
    $member = signedTokenMember();
    $other = signedTokenMember(['email' => 'altro@example.test']);
    $service = app(SignedTokenService::class);
    $token = $service->issue($member);
    [$body, $sig] = explode('.', $token);

    // payload riscritto con un altro id e la firma originale
    $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
    $payload['m'] = $other->id;
    $payload['e'] = 'altro@example.test';
    $forged = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=').'.'.$sig;

    expect($service->verify($forged))->toBe(['valid' => false, 'reason' => 'invalid'])
        ->and($service->verify($body.'.'.strrev($sig))['reason'])->toBe('invalid')
        ->and($service->verify('non-un-token')['reason'])->toBe('invalid')
        ->and($service->verify('')['reason'])->toBe('invalid');
});

test('a token signed with another app key is rejected', function () {
    $member = signedTokenMember();
    $token = app(SignedTokenService::class)->issue($member);

    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    expect(app(SignedTokenService::class)->verify($token)['reason'])->toBe('invalid');
});

test('an expired token is rejected', function () {
    $member = signedTokenMember();
    $service = app(SignedTokenService::class);
    $token = $service->issue($member, now()->subDays(8));

    expect($service->verify($token))->toBe(['valid' => false, 'reason' => 'expired']);
});

test('the expiry follows member-invite.expiry_days', function () {
    config(['member-invite.expiry_days' => 2]);
    $service = app(SignedTokenService::class);
    $token = $service->issue(signedTokenMember(), now()->subDays(3));

    expect($service->verify($token)['reason'])->toBe('expired');
});

test('a token is rejected when the member email changed', function () {
    $member = signedTokenMember();
    $service = app(SignedTokenService::class);
    $token = $service->issue($member);

    $member->update(['email' => 'nuova@example.test']);

    expect($service->verify($token))->toBe(['valid' => false, 'reason' => 'email_changed']);
});

test('the email comparison ignores case and spaces', function () {
    $member = signedTokenMember(['email' => 'Tesserato@Example.test']);
    $service = app(SignedTokenService::class);
    $token = $service->issue($member);

    $member->update(['email' => ' tesserato@example.test ']);

    expect($service->verify($token)['valid'])->toBeTrue();
});

test('a token is rejected when the member no longer exists', function () {
    $member = signedTokenMember();
    $service = app(SignedTokenService::class);
    $token = $service->issue($member);

    $member->delete();

    expect($service->verify($token))->toBe(['valid' => false, 'reason' => 'not_found']);
});

test('a member without email cannot get a token', function () {
    app(SignedTokenService::class)->issue(signedTokenMember(['email' => null]));
})->throws(InvalidArgumentException::class);

// --- API ---

test('verify api requires authentication', function () {
    $this->postJson('/api/v1/signed-tokens/verify', ['token' => 'x'])->assertUnauthorized();
});

test('verify api requires the verify-tokens ability', function () {
    Sanctum::actingAs(staffUser(), ['read']);

    $this->postJson('/api/v1/signed-tokens/verify', ['token' => 'x'])->assertForbidden();
});

test('verify api is forbidden for socio role', function () {
    Sanctum::actingAs(staffUser('socio'), ['verify-tokens']);

    $this->postJson('/api/v1/signed-tokens/verify', ['token' => 'x'])->assertForbidden();
});

test('verify api returns the current member data for a valid token', function () {
    $member = signedTokenMember(['nome' => 'Ada', 'cognome' => 'Prova', 'stato' => 'moroso']);
    $token = app(SignedTokenService::class)->issue($member);
    Sanctum::actingAs(staffUser(), ['verify-tokens']);

    $this->postJson('/api/v1/signed-tokens/verify', ['token' => $token])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('member.id', $member->id)
        ->assertJsonPath('member.email', 'tesserato@example.test')
        ->assertJsonPath('member.nome', 'Ada')
        ->assertJsonPath('member.cognome', 'Prova')
        ->assertJsonPath('member.stato', 'moroso')
        ->assertJsonStructure(['issued_at', 'expires_at']);
});

test('verify api rejects an invalid token with a reason', function () {
    Sanctum::actingAs(staffUser(), ['verify-tokens']);

    $this->postJson('/api/v1/signed-tokens/verify', ['token' => 'abc.def'])
        ->assertStatus(422)
        ->assertExactJson(['valid' => false, 'reason' => 'invalid']);
});

test('verify api validates the body', function () {
    Sanctum::actingAs(staffUser(), ['verify-tokens']);

    $this->postJson('/api/v1/signed-tokens/verify', [])->assertStatus(422)->assertJsonValidationErrors('token');
});

test('verify-tokens is an available api token permission', function () {
    expect(\Laravel\Jetstream\Jetstream::$permissions)->toContain('verify-tokens');
});

// --- Email di approvazione ---

test('the approval email resolves the signed_token placeholder', function () {
    EmailTemplate::where('tipo', 'notifica_approvazione_socio')->update([
        'body_html' => '<p><a href="https://esempio.test/attiva?token={{signed_token}}">Attiva</a> ({{expiry_days}} giorni)</p>',
    ]);
    $member = signedTokenMember(['stato' => 'aspirante']);

    $this->actingAs(staffUser())->post(route('members.accept-admission', $member), ['invia_email' => true])
        ->assertRedirect(route('members.show', $member));

    $messages = sentMessages();
    expect($messages)->toHaveCount(1);
    $html = $messages[0]->getOriginalMessage()->getHtmlBody();
    preg_match('/token=([A-Za-z0-9_.-]+)/', $html, $m);
    expect($html)->toContain('(7 giorni)')
        ->and(app(SignedTokenService::class)->verify($m[1])['member']->id)->toBe($member->id);
});

test('staff can resend the approval email to an active member', function () {
    EmailTemplate::where('tipo', 'notifica_approvazione_socio')->update(['body_html' => '<p>{{signed_token}}</p>']);
    $member = signedTokenMember();

    $this->actingAs(staffUser('segreteria'))->post(route('members.resend-approval-email', $member))
        ->assertRedirect(route('members.show', $member))
        ->assertSessionHas('flash.type', 'success');

    expect(sentMessages())->toHaveCount(1);
});

test('the approval email is not resent to a member who is not active', function () {
    $member = signedTokenMember(['stato' => 'moroso']);

    $this->actingAs(staffUser())->post(route('members.resend-approval-email', $member))
        ->assertSessionHas('flash.type', 'error');

    expect(sentMessages())->toHaveCount(0);
});

test('the approval email is not resent to a member without email', function () {
    $member = signedTokenMember(['email' => null]);

    $this->actingAs(staffUser())->post(route('members.resend-approval-email', $member))
        ->assertSessionHas('flash.type', 'error');

    expect(sentMessages())->toHaveCount(0);
});

test('a socio cannot resend the approval email, not even to themselves', function () {
    $member = signedTokenMember();
    $user = staffUser('socio');
    $member->update(['user_id' => $user->id]);

    $this->actingAs($user)->post(route('members.resend-approval-email', $member))->assertForbidden();

    expect(sentMessages())->toHaveCount(0);
});
