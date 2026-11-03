<?php

use App\Models\Member;
use App\Models\MemberType;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
});

test('members index is accessible by user with segreteria role', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'segreteria')->first());

    $response = $this->actingAs($user)->get(route('members.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page->component('Members/Index')->has('members'));
});

test('members index shows members', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());

    $type = MemberType::first();
    Member::factory()->count(2)->create(['member_type_id' => $type->id]);

    $response = $this->actingAs($user)->get(route('members.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page->has('members')->has('members.data'));
});

test('members create is accessible by segreteria', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'segreteria')->first());

    $response = $this->actingAs($user)->get(route('members.create'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page->component('Members/Create')->has('memberTypes')->has('tags'));
});

test('storing a member creates tags on the fly and attaches them', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'segreteria')->first());
    $type = MemberType::first();

    $response = $this->actingAs($user)->post(route('members.store'), [
        'member_type_id' => $type->id,
        'nome' => 'Mario',
        'cognome' => 'Rossi',
        'email' => 'mario@example.com',
        'stato' => 'attivo',
        'tags' => ['vgf26', 'FONDATORI'],
    ]);

    $response->assertRedirect(route('members.index'));

    $member = Member::where('email', 'mario@example.com')->first();
    expect($member)->not->toBeNull();
    expect($member->tags()->pluck('name')->sort()->values()->all())->toBe(['FONDATORI', 'VGF26']);
    expect(Tag::where('name', 'VGF26')->exists())->toBeTrue();
    expect(Tag::count())->toBe(2);
});

test('updating a member syncs tags and reuses existing ones', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    $type = MemberType::first();
    $existing = Tag::factory()->create(['name' => 'VGF26']);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $member->tags()->attach($existing);

    $response = $this->actingAs($user)->put(route('members.update', $member), [
        'member_type_id' => $type->id,
        'nome' => $member->nome,
        'cognome' => $member->cognome,
        'email' => $member->email,
        'stato' => $member->stato,
        'tags' => ['VGF26', 'nuova'],
    ]);

    $response->assertRedirect(route('members.show', $member));
    $member->refresh();
    expect($member->tags()->pluck('name')->sort()->values()->all())->toBe(['NUOVA', 'VGF26']);
    expect(Tag::where('name', 'VGF26')->count())->toBe(1);
});

test('members index can filter by tag', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    $type = MemberType::first();
    $tag = Tag::factory()->create(['name' => 'FONDATORI']);
    $withTag = Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'ConEtichetta']);
    $withoutTag = Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'SenzaEtichetta']);
    $withTag->tags()->attach($tag);

    $response = $this->actingAs($user)->get(route('members.index', ['tag_id' => $tag->id]));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Members/Index')
        ->has('members.data', 1)
        ->where('members.data.0.cognome', 'ConEtichetta')
        ->where('filters.tag_id', (string) $tag->id)
    );
    expect(Member::where('cognome', 'SenzaEtichetta')->exists())->toBeTrue();
});
