<?php

use App\Models\EmailTemplate;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Role;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
    $this->seed(\Database\Seeders\EmailTemplatesSeeder::class);
});

function languageAdmin(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());

    return $user;
}

function languageMember(array $attrs = []): Member
{
    return Member::factory()->create(array_merge([
        'member_type_id' => MemberType::first()->id,
        'email' => 'socio@example.test',
        'stato' => 'attivo',
    ], $attrs));
}

function lastSentMessage()
{
    $messages = iterator_to_array(app('mailer')->getSymfonyTransport()->messages());

    return end($messages)->getOriginalMessage();
}

test('a new member defaults to Italian', function () {
    expect(languageMember()->fresh()->lingua)->toBe('it');
});

test('staff can set the member language', function () {
    $this->actingAs(languageAdmin())->post(route('members.store'), [
        'member_type_id' => MemberType::first()->id,
        'nome' => 'John',
        'cognome' => 'Smith',
        'lingua' => 'en',
    ])->assertRedirect(route('members.index'));

    expect(Member::where('cognome', 'Smith')->first()->lingua)->toBe('en');
});

test('an unsupported language is rejected', function () {
    $this->actingAs(languageAdmin())->post(route('members.store'), [
        'member_type_id' => MemberType::first()->id,
        'nome' => 'John',
        'cognome' => 'Smith',
        'lingua' => 'fr',
    ])->assertSessionHasErrors('lingua');
});

test('the approval email uses the Italian body for an Italian member', function () {
    $member = languageMember();

    $this->actingAs(languageAdmin())->post(route('members.resend-approval-email', $member));

    $message = lastSentMessage();
    expect($message->getSubject())->toContain('Domanda di ammissione accolta')
        ->and($message->getHtmlBody())->toContain('La tua domanda di ammissione è stata accolta');
});

test('the approval email uses the English body for an English member', function () {
    $member = languageMember(['lingua' => 'en']);

    $this->actingAs(languageAdmin())->post(route('members.resend-approval-email', $member));

    $message = lastSentMessage();
    expect($message->getSubject())->toContain('Membership application accepted')
        ->and($message->getHtmlBody())->toContain('Your membership application has been accepted')
        ->and($message->getHtmlBody())->not->toContain('La tua domanda');
});

test('an empty English body falls back to the Italian text', function () {
    EmailTemplate::where('tipo', 'notifica_approvazione_socio')->update(['subject_en' => '', 'body_html_en' => '<p></p>']);

    [$subject, $body] = EmailTemplate::where('tipo', 'notifica_approvazione_socio')->first()->textsFor('en');

    expect($subject)->toContain('Domanda di ammissione accolta')
        ->and($body)->toContain('La tua domanda di ammissione è stata accolta');
});

test('an empty English subject falls back to the Italian subject', function () {
    EmailTemplate::where('tipo', 'ricevuta')->update(['subject_en' => null]);

    $rendered = EmailTemplate::render('ricevuta', ['receipt_number' => '7', 'appName' => 'ETS'], 'en');

    expect($rendered['subject'])->toBe('[ETS] Ricevuta n. 7')
        ->and($rendered['body'])->toContain('Please find attached receipt no.');
});

test('the template editor saves both languages', function () {
    $this->actingAs(languageAdmin())->put(route('email-templates.update', 'ricevuta'), [
        'subject' => 'Oggetto IT',
        'body_html' => '<p>Corpo IT</p>',
        'subject_en' => 'Subject EN',
        'body_html_en' => '<p>Body EN</p>',
    ])->assertRedirect(route('email-templates.index'));

    $template = EmailTemplate::where('tipo', 'ricevuta')->first();
    expect($template->body_html)->toBe('<p>Corpo IT</p>')
        ->and($template->subject_en)->toBe('Subject EN')
        ->and($template->body_html_en)->toBe('<p>Body EN</p>');
});
