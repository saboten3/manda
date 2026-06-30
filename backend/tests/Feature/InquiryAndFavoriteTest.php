<?php

use App\Models\Company;
use App\Models\Inquiry;
use App\Models\MaProject;
use App\Models\UserNotification;

function publishedProject(): MaProject
{
    $refs = seedReferenceData();
    $company = Company::factory()->create();

    return MaProject::factory()->for($company)->create([
        'title' => '譲渡案件',
        'industry_id' => $refs['industry']->id,
        'area_id' => $refs['area']->id,
        'is_public' => true,
        'status' => MaProject::STATUS_PUBLISHED,
    ]);
}

it('stores an inquiry and notifies admins', function () {
    $admin = makeAdmin();
    $project = publishedProject();

    $this->postJson('/api/inquiries', [
        'project_id' => $project->id,
        'name' => '問合せ太郎',
        'email' => 'inq@example.com',
        'message' => '資料希望',
    ])->assertCreated();

    expect(Inquiry::query()->count())->toBe(1);
    expect(UserNotification::query()->where('user_id', $admin->id)->where('type', 'inquiry.created')->count())->toBe(1);
});

it('toggles a favorite via project endpoint', function () {
    $member = makeMember();
    $project = publishedProject();

    // initial state -> false
    $this->actingAs($member, 'sanctum')
        ->getJson("/api/favorites/project/{$project->id}")
        ->assertOk()->assertJsonPath('favorited', false);

    // add
    $this->actingAs($member, 'sanctum')
        ->postJson('/api/favorites', ['project_id' => $project->id])
        ->assertCreated()->assertJsonPath('favorited', true);

    // check
    $this->actingAs($member, 'sanctum')
        ->getJson("/api/favorites/project/{$project->id}")
        ->assertOk()->assertJsonPath('favorited', true);

    // remove
    $this->actingAs($member, 'sanctum')
        ->deleteJson("/api/favorites/project/{$project->id}")
        ->assertOk()->assertJsonPath('favorited', false);
});

it('blocks adding favorite for non-public project', function () {
    $member = makeMember();
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    $draft = MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id,
        'area_id' => $refs['area']->id,
        'is_public' => false,
        'status' => MaProject::STATUS_DRAFT,
    ]);

    $this->actingAs($member, 'sanctum')
        ->postJson('/api/favorites', ['project_id' => $draft->id])
        ->assertNotFound();
});

it('marks notifications as read individually and in bulk', function () {
    $admin = makeAdmin();
    UserNotification::query()->create([
        'user_id' => $admin->id,
        'type' => 'test',
        'title' => '通知1',
    ]);
    UserNotification::query()->create([
        'user_id' => $admin->id,
        'type' => 'test',
        'title' => '通知2',
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/notifications')
        ->assertOk();
    expect($response->json('meta_extra.unread_count'))->toBe(2);

    $firstId = $response->json('data.0.id');
    $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/notifications/{$firstId}/read")
        ->assertOk();

    $this->actingAs($admin, 'sanctum')
        ->patchJson('/api/notifications/read-all')
        ->assertOk();

    expect(UserNotification::query()->whereNull('read_at')->count())->toBe(0);
});
