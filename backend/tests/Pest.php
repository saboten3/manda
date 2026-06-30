<?php

use App\Models\Area;
use App\Models\Industry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Quickly create the baseline reference data used by most feature tests.
 */
function seedReferenceData(): array
{
    $admin = Role::query()->firstOrCreate(['slug' => 'admin'], ['name' => '管理者']);
    $sales = Role::query()->firstOrCreate(['slug' => 'sales_staff'], ['name' => '営業担当者']);
    $broker = Role::query()->firstOrCreate(['slug' => 'broker'], ['name' => '仲介担当者']);
    $member = Role::query()->firstOrCreate(['slug' => 'member'], ['name' => '会員']);

    $industry = Industry::query()->firstOrCreate(['slug' => 'it'], ['name' => 'IT']);
    $area = Area::query()->firstOrCreate(['slug' => 'kanto'], ['name' => '関東']);

    return compact('admin', 'sales', 'broker', 'member', 'industry', 'area');
}

function makeAdmin(?string $email = null): User
{
    $roles = seedReferenceData();

    return User::query()->create([
        'name' => 'Test Admin',
        'email' => $email ?? 'admin-'.uniqid().'@example.com',
        'password' => Hash::make('password'),
        'is_admin' => true,
        'role_id' => $roles['admin']->id,
    ]);
}

function makeMember(?string $email = null): User
{
    $roles = seedReferenceData();

    return User::query()->create([
        'name' => 'Test Member',
        'email' => $email ?? 'member-'.uniqid().'@example.com',
        'password' => Hash::make('password'),
        'is_admin' => false,
        'role_id' => $roles['member']->id,
    ]);
}
