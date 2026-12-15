<?php

use App\Models\Role;
use App\Models\User;
use Symfony\Component\Mime\Email;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(\Database\Seeders\RoleSeeder::class);
    config(['mail.default' => 'array']);
});

function composeUser(string $role = 'segreteria'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', $role)->first());

    return $user;
}

/** @return list<Email> */
function sentEmails(): array
{
    return app('mailer')->getSymfonyTransport()->messages()
        ->map(fn ($sent) => $sent->getOriginalMessage())
        ->values()
        ->all();
}

/** PNG 1x1 valido. */
function tinyPngBase64(): string
{
    return 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
}

test('sends a plain text email', function () {
    $response = $this->actingAs(composeUser())->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'Ciao',
        'body' => "Prima riga\nSeconda riga",
        'is_html' => false,
    ]);

    $response->assertRedirect(route('mail.compose'));
    $response->assertSessionHasNoErrors();
    $emails = sentEmails();
    expect($emails)->toHaveCount(1);
    expect($emails[0]->getTextBody())->toBe("Prima riga\nSeconda riga");
    expect($emails[0]->getHtmlBody())->toBeNull();
});

test('sends an html email wrapped in a minimal document', function () {
    $response = $this->actingAs(composeUser('admin'))->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'HTML',
        'body' => '<p>Ciao <strong>mondo</strong></p>',
        'is_html' => true,
    ]);

    $response->assertSessionHasNoErrors();
    $emails = sentEmails();
    expect($emails)->toHaveCount(1);
    $html = $emails[0]->getHtmlBody();
    expect($html)->toContain('<p>Ciao <strong>mondo</strong></p>')
        ->toContain('<!DOCTYPE html>')
        ->toContain('font-family:Arial,Helvetica,sans-serif');
    expect($emails[0]->getAttachments())->toBeEmpty();
});

test('embeds data url images as inline cid parts', function () {
    $src = 'data:image/png;base64,' . tinyPngBase64();
    $response = $this->actingAs(composeUser())->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'Con immagine',
        'body' => '<p>Foto:</p><img src="' . $src . '" style="max-width: 100%; height: auto;"><p>di nuovo</p><img src="' . $src . '">',
        'is_html' => true,
    ]);

    $response->assertSessionHasNoErrors();
    $emails = sentEmails();
    expect($emails)->toHaveCount(1);
    $email = $emails[0];
    $html = $email->getHtmlBody();
    expect($html)->not->toContain('data:image');

    $parts = $email->getAttachments();
    expect($parts)->toHaveCount(1); // stessa immagine incorporata una sola volta
    $part = $parts[0];
    expect($part->getDisposition())->toBe('inline');
    expect($part->getMediaType() . '/' . $part->getMediaSubtype())->toBe('image/png');
    expect(substr_count($html, 'src="cid:' . $part->getContentId() . '"'))->toBe(2);

    // Il messaggio serializzato contiene la parte inline con Content-ID.
    expect($email->toString())->toContain('Content-ID: <' . $part->getContentId() . '>');
});

test('rejects data urls with a non allowed mime type', function () {
    $response = $this->actingAs(composeUser())->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'SVG',
        'body' => '<p>x</p><img src="data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>') . '">',
        'is_html' => true,
    ]);

    $response->assertSessionHasErrors('body');
    expect(sentEmails())->toBeEmpty();
});

test('rejects images whose content does not match an allowed type', function () {
    $response = $this->actingAs(composeUser())->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'Finta',
        'body' => '<img src="data:image/png;base64,' . base64_encode('<?php echo 1;') . '">',
        'is_html' => true,
    ]);

    $response->assertSessionHasErrors('body');
    expect(sentEmails())->toBeEmpty();
});

test('rejects an empty html body', function () {
    $response = $this->actingAs(composeUser())->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'Vuoto',
        'body' => '<p></p>',
        'is_html' => true,
    ]);

    $response->assertSessionHasErrors('body');
    expect(sentEmails())->toBeEmpty();
});

test('forbids users without admin or segreteria role', function () {
    $response = $this->actingAs(composeUser('socio'))->post(route('mail.send'), [
        'to' => 'uno@example.com',
        'subject' => 'No',
        'body' => 'Testo',
    ]);

    $response->assertForbidden();
    expect(sentEmails())->toBeEmpty();
});
