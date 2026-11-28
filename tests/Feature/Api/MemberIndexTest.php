<?php

use App\Models\Member;
use App\Models\MemberType;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->seed(\Database\Seeders\MemberTypeSeeder::class);
});

function actingAsApiUser(User $user, array $abilities = ['read']): User
{
    Sanctum::actingAs($user, $abilities);

    return $user;
}

test('api members index requires authentication', function () {
    $this->getJson('/api/v1/members')->assertUnauthorized();
});

test('api members index requires read ability', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user, ['create']);

    $this->getJson('/api/v1/members')->assertForbidden();
});

test('api members index is forbidden for socio role', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'socio')->first());
    actingAsApiUser($user, ['read']);

    $this->getJson('/api/v1/members')->assertForbidden();
});

test('api members index returns paginated members for admin', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    Member::factory()->count(2)->create(['member_type_id' => $type->id]);

    $response = $this->getJson('/api/v1/members');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                ['id', 'nome', 'cognome', 'full_name', 'stato', 'in_regola_con_quota', 'member_type', 'tags'],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ])
        ->assertJsonPath('meta.total', 2);
});

test('api members index is accessible by segreteria', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'segreteria')->first());
    actingAsApiUser($user);

    $this->getJson('/api/v1/members')->assertOk();
});

test('api members index respects per_page', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    Member::factory()->count(3)->create(['member_type_id' => $type->id]);

    $this->getJson('/api/v1/members?per_page=2')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonCount(2, 'data');
});

test('api members index can search with q', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'Rossi', 'nome' => 'Mario']);
    Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'Bianchi', 'nome' => 'Luigi']);

    $this->getJson('/api/v1/members?q=Rossi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cognome', 'Rossi');
});

test('api members index can filter by stato', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    Member::factory()->create(['member_type_id' => $type->id, 'stato' => 'attivo', 'cognome' => 'Attivo']);
    Member::factory()->create(['member_type_id' => $type->id, 'stato' => 'aspirante', 'cognome' => 'Aspirante']);

    $this->getJson('/api/v1/members?stato=attivo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cognome', 'Attivo');
});

test('api members index can filter by tag_id', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    $tag = Tag::factory()->create(['name' => 'FONDATORI']);
    $withTag = Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'ConEtichetta']);
    Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'SenzaEtichetta']);
    $withTag->tags()->attach($tag);

    $this->getJson('/api/v1/members?tag_id='.$tag->id)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cognome', 'ConEtichetta');
});

test('api members index can filter by in_regola', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('name', 'admin')->first());
    actingAsApiUser($user);

    $type = MemberType::first();
    Member::factory()->create(['member_type_id' => $type->id, 'cognome' => 'SenzaQuota']);

    $this->getJson('/api/v1/members?in_regola=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cognome', 'SenzaQuota');

    $this->getJson('/api/v1/members?in_regola=1')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
