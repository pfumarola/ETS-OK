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

test('invite email is bilingual and carries an English link', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('name', 'admin')->first());

    $this->actingAs($admin)
        ->post(route('members.invites.store'), ['email' => 'aspirante@example.test'])
        ->assertRedirect(route('members.index'));

    $messages = iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
    expect($messages)->toHaveCount(1);

    $body = $messages[0]->getOriginalMessage()->getHtmlBody();
    $token = MemberInvite::latest('id')->first()->token;

    expect($body)
        ->toContain('Sei stato/a invitato/a')
        ->toContain('You have been invited')
        ->toContain(route('members.admission-request.form', ['token' => $token, 'lang' => 'en']));
});

test('validation errors follow the language chosen on the form', function () {
    $invite = admissionInvite();

    $this->post(route('members.admission-request.store', $invite->token), ['lang' => 'en'])
        ->assertSessionHasErrors(['cognome' => 'The last name field is required.']);

    $this->post(route('members.admission-request.store', $invite->token), ['lang' => 'it'])
        ->assertSessionHasErrors(['cognome' => 'Il campo cognome è obbligatorio.']);
});
