<?php

use App\Models\Company;
use App\Models\MaProject;
use App\Models\Negotiation;
use App\Models\Role;
use App\Models\User;

function negotiationProject(): MaProject
{
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    return MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id,
        'area_id' => $refs['area']->id,
        'is_public' => true,
        'status' => MaProject::STATUS_PUBLISHED,
    ]);
}

it('lists negotiations and filters by staff and keyword and date', function () {
    $admin = makeAdmin();
    $project = negotiationProject();

    $staff = User::query()->create([
        'name' => '営業担当 A', 'email' => 'sales-a@example.com',
        'password' => bcrypt('password'), 'is_admin' => false,
        'role_id' => Role::query()->where('slug', Role::SLUG_SALES_STAFF)->value('id'),
    ]);

    Negotiation::query()->create([
        'project_id' => $project->id,
        'staff_user_id' => $staff->id,
        'status' => Negotiation::STATUS_INITIAL,
        'note' => 'NDA待ち',
        'last_contacted_at' => now()->subDays(2),
    ]);
    Negotiation::query()->create([
        'project_id' => $project->id,
        'staff_user_id' => $admin->id,
        'status' => Negotiation::STATUS_NDA,
        'note' => 'デューデリ準備',
        'last_contacted_at' => now()->subDays(60),
    ]);

    // staff filter
    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/negotiations?staff_user_id='.$staff->id)
        ->assertOk()->assertJsonCount(1, 'data');

    // keyword filter
    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/negotiations?keyword=NDA')
        ->assertOk()->assertJsonCount(1, 'data');

    // date filter narrows
    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/negotiations?from='.now()->subDays(5)->toDateString())
        ->assertOk()->assertJsonCount(1, 'data');

    // invalid date_field falls back
    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/negotiations?date_field=hack')
        ->assertOk()->assertJsonPath('meta_extra.date_field', 'last_contacted_at');
});

it('notifies buyer when negotiation status changes', function () {
    $admin = makeAdmin();
    $buyer = makeMember();
    $project = negotiationProject();

    $negotiation = Negotiation::query()->create([
        'project_id' => $project->id,
        'buyer_user_id' => $buyer->id,
        'staff_user_id' => $admin->id,
        'status' => Negotiation::STATUS_INITIAL,
    ]);

    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/admin/negotiations/{$negotiation->id}", [
            'project_id' => $project->id,
            'buyer_user_id' => $buyer->id,
            'staff_user_id' => $admin->id,
            'status' => Negotiation::STATUS_NDA,
        ])->assertOk();

    expect(\App\Models\UserNotification::query()
        ->where('user_id', $buyer->id)
        ->where('type', 'negotiation.status_updated')
        ->count())->toBe(1);
});

it('blocks non-staff from listing negotiations', function () {
    $member = makeMember();

    $this->actingAs($member, 'sanctum')
        ->getJson('/api/admin/negotiations')
        ->assertForbidden();
});
