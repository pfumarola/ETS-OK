<?php

use App\Models\Conto;
use App\Models\Incasso;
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
    $this->conto = Conto::create(['name' => 'Cassa', 'code' => 'CASSA', 'type' => 'cassa', 'attivo' => true]);
});

function incassoAdmin(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());

    return $user;
}

function incassoMember(array $attrs = []): Member
{
    return Member::factory()->create(array_merge([
        'member_type_id' => MemberType::first()->id,
        'email' => 'socio@example.test',
        'stato' => 'attivo',
    ], $attrs));
}

function sentReceiptMessages(): array
{
    return iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
}

function incassoPayload(Member $member, int $contoId, array $attrs = []): array
{
    return array_merge([
        'type' => 'donazione',
        'member_id' => $member->id,
        'amount' => '25.00',
        'paid_at' => now()->toDateString(),
        'conto_id' => $contoId,
        'description' => 'Erogazione liberale',
        'issue_receipt' => true,
        'genera_prima_nota' => false,
    ], $attrs);
}

test('the receipt is emailed to the member when requested', function () {
    $member = incassoMember();

    $this->actingAs(incassoAdmin())
        ->post(route('incassi.store'), incassoPayload($member, $this->conto->id, ['send_receipt_email' => true]))
        ->assertSessionHas('flash.type', 'success');

    $incasso = Incasso::first();
    expect($incasso->receipt)->not->toBeNull();

    $messages = sentReceiptMessages();
    expect($messages)->toHaveCount(1);
    $message = end($messages)->getOriginalMessage();
    expect($message->getTo()[0]->getAddress())->toBe('socio@example.test')
        ->and($message->getSubject())->toContain('Ricevuta n. '.$incasso->receipt->number)
        ->and($message->getAttachments())->toHaveCount(1);
});

test('the receipt email uses the English body for an English member', function () {
    $member = incassoMember(['lingua' => 'en']);

    $this->actingAs(incassoAdmin())
        ->post(route('incassi.store'), incassoPayload($member, $this->conto->id, ['send_receipt_email' => true]));

    $messages = sentReceiptMessages();
    $message = end($messages)->getOriginalMessage();
    expect($message->getSubject())->toContain('Receipt no.');
});

test('no email is sent when the option is off', function () {
    $member = incassoMember();

    $this->actingAs(incassoAdmin())
        ->post(route('incassi.store'), incassoPayload($member, $this->conto->id, ['send_receipt_email' => false]));

    expect(Incasso::first()->receipt)->not->toBeNull()
        ->and(sentReceiptMessages())->toHaveCount(0);
});

test('no email is sent when the member has no email address', function () {
    $member = incassoMember(['email' => null]);

    $this->actingAs(incassoAdmin())
        ->post(route('incassi.store'), incassoPayload($member, $this->conto->id, ['send_receipt_email' => true]))
        ->assertSessionHas('flash.type', 'success');

    expect(sentReceiptMessages())->toHaveCount(0);
});

test('no email is sent when no receipt is issued', function () {
    $member = incassoMember();

    $this->actingAs(incassoAdmin())
        ->post(route('incassi.store'), incassoPayload($member, $this->conto->id, ['issue_receipt' => false, 'send_receipt_email' => true]));

    expect(Incasso::first()->receipt)->toBeNull()
        ->and(sentReceiptMessages())->toHaveCount(0);
});
