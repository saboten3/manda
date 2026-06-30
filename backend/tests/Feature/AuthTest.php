<?php

use App\Models\Role;
use App\Models\User;

it('registers a new member and returns a token', function () {
    seedReferenceData();

    $response = $this->postJson('/api/register', [
        'name' => '田中太郎',
        'email' => 'tanaka@example.com',
        'password' => 'password',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

    $user = User::query()->where('email', 'tanaka@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role?->slug)->toBe(Role::SLUG_MEMBER);
});

it('logs in an existing user and rejects bad credentials', function () {
    $member = makeMember('login@example.com');

    $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'password',
    ])->assertOk()->assertJsonStructure(['token']);

    $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'wrong',
    ])->assertUnprocessable();

    expect($member->id)->toBeGreaterThan(0);
});

it('logs out the current user (revokes token)', function () {
    $member = makeMember();
    $this->actingAs($member, 'sanctum')->postJson('/api/logout')->assertNoContent();
});

it('returns the authenticated user from /api/user', function () {
    $member = makeMember('whoami@example.com');
    $this->actingAs($member, 'sanctum')
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'whoami@example.com');
});
