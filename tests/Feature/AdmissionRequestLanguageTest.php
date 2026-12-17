<?php

use App\Models\MemberInvite;
use App\Models\Role;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    config(['member-invite.expiry_days' => 7]);
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
    $this->seed(\Database\Seeders\EmailTemplatesSeeder::class);
});

function admissionInvite(): MemberInvite
{
    return MemberInvite::create([
        'email' => 'aspirante@example.test',
        'token' => MemberInvite::generateUniqueToken(),
        'expires_at' => now()->addDays(7),
    ]);
}

function inviteAdmin(): User
{
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('name', 'admin')->first());

    return $admin;
}

test('an Italian invite uses the Italian body and the plain link', function () {
    $this->actingAs(inviteAdmin())
        ->post(route('members.invites.store'), ['email' => 'aspirante@example.test'])
        ->assertRedirect(route('members.index'));

    $messages = iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
    expect($messages)->toHaveCount(1);

    $message = $messages[0]->getOriginalMessage();
    $body = $message->getHtmlBody();
    $token = MemberInvite::latest('id')->first()->token;

    expect($message->getSubject())->toContain('Invito a presentare domanda di ammissione')
        ->and($body)->toContain('Sei stato/a invitato/a')
        ->and($body)->not->toContain('You have been invited')
        ->and($body)->toContain(route('members.admission-request.form', ['token' => $token]))
        ->and($body)->not->toContain('lang=en');
});

test('an English invite uses the English body and opens the form in English', function () {
    $this->actingAs(inviteAdmin())
        ->post(route('members.invites.store'), ['email' => 'aspirante@example.test', 'lingua' => 'en'])
        ->assertRedirect(route('members.index'));

    $messages = iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
    $message = $messages[0]->getOriginalMessage();
    $body = $message->getHtmlBody();
    $token = MemberInvite::latest('id')->first()->token;

    expect($message->getSubject())->toContain('Invitation to apply for membership')
        ->and($body)->toContain('You have been invited')
        ->and($body)->not->toContain('Sei stato/a invitato/a')
        ->and($body)->toContain(e(route('members.admission-request.form', ['token' => $token, 'lang' => 'en'])));
});

test('the language chosen on the admission form is saved on the member', function () {
    $invite = admissionInvite();

    $this->post(route('members.admission-request.store', $invite->token), [
        'lang' => 'en',
        'member_type_id' => \App\Models\MemberType::first()->id,
        'nome' => 'Jane',
        'cognome' => 'Doe',
        'email' => 'aspirante@example.test',
        'privacy_accepted' => true,
    ])->assertOk();

    expect(\App\Models\Member::where('email', 'aspirante@example.test')->first()->lingua)->toBe('en');
});

test('validation errors follow the language chosen on the form', function () {
    $invite = admissionInvite();

    $this->post(route('members.admission-request.store', $invite->token), ['lang' => 'en'])
        ->assertSessionHasErrors(['cognome' => 'The last name field is required.']);

    $this->post(route('members.admission-request.store', $invite->token), ['lang' => 'it'])
        ->assertSessionHasErrors(['cognome' => 'Il campo cognome è obbligatorio.']);
});
