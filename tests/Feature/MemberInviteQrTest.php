<?php

use App\Models\Member;
use App\Models\MemberInvite;
use App\Models\MemberType;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    config(['member-invite.expiry_days' => 7]);
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
    $this->seed(\Database\Seeders\EmailTemplatesSeeder::class);
});

function qrInviteAdmin(): User
{
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('name', 'admin')->first());

    return $admin;
}

test('a QR invite sends no email and shows the link as a QR code', function () {
    $response = $this->actingAs(qrInviteAdmin())
        ->post(route('members.invites.store'), ['invio' => 'qr', 'email' => 'aspirante@example.test', 'lingua' => 'en']);

    $invite = MemberInvite::latest('id')->first();
    $response->assertRedirect(route('members.invites.qr', ['invite' => $invite->id, 'lang' => 'en']));

    expect(iterator_to_array(app('mailer')->getSymfonyTransport()->messages()))->toHaveCount(0);

    $this->get(route('members.invites.qr', ['invite' => $invite->id, 'lang' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Members/InviteQr')
            ->where('link', route('members.admission-request.form', ['token' => $invite->token, 'lang' => 'en']))
            ->where('email', 'aspirante@example.test')
            ->where('qrSvg', fn ($svg) => str_starts_with($svg, '<svg')));
});

test('a QR invite can be created without an email, which the applicant then types', function () {
    $this->actingAs(qrInviteAdmin())
        ->post(route('members.invites.store'), ['invio' => 'qr'])
        ->assertRedirect();

    $invite = MemberInvite::latest('id')->first();
    expect($invite->email)->toBeNull();

    $this->get(route('members.admission-request.form', $invite->token))
        ->assertInertia(fn (Assert $page) => $page->where('emailLocked', false)->where('email', ''));

    $this->post(route('members.admission-request.store', $invite->token), [
        'member_type_id' => MemberType::first()->id,
        'nome' => 'Mario',
        'cognome' => 'Rossi',
        'email' => 'mario@example.test',
        'privacy_accepted' => true,
    ])->assertOk();

    expect(Member::where('email', 'mario@example.test')->exists())->toBeTrue()
        ->and($invite->fresh()->used_at)->not->toBeNull();
});

test('an email invite still requires an email', function () {
    $this->actingAs(qrInviteAdmin())
        ->post(route('members.invites.store'), ['invio' => 'email'])
        ->assertSessionHasErrors('email');
});

test('the QR page of a used invite redirects back to the invite form', function () {
    $invite = MemberInvite::create([
        'email' => null,
        'token' => MemberInvite::generateUniqueToken(),
        'expires_at' => now()->addDays(7),
    ]);
    $invite->markAsUsed();

    $this->actingAs(qrInviteAdmin())
        ->get(route('members.invites.qr', $invite->id))
        ->assertRedirect(route('members.invites.create'));
});
