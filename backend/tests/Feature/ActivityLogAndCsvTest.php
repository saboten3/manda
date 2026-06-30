<?php

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Inquiry;
use App\Models\MaProject;

it('returns activity logs with distinct_actions in meta_extra', function () {
    $admin = makeAdmin();
    ActivityLog::query()->create([
        'user_id' => $admin->id, 'action' => 'project.created',
        'subject_type' => 'App\\Models\\MaProject', 'subject_id' => 1,
    ]);
    ActivityLog::query()->create([
        'user_id' => $admin->id, 'action' => 'project.updated',
        'subject_type' => 'App\\Models\\MaProject', 'subject_id' => 1,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/activity-logs')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    expect($response->json('meta_extra.distinct_actions'))->toEqualCanonicalizing(['project.created', 'project.updated']);

    // filter
    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/activity-logs?action=project.updated')
        ->assertOk()->assertJsonCount(1, 'data');
});

it('exports inquiries as CSV with BOM and UTF-8 headers', function () {
    $admin = makeAdmin();
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    $project = MaProject::factory()->for($company)->create([
        'title' => 'CSV対象',
        'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => true, 'status' => MaProject::STATUS_PUBLISHED,
    ]);
    Inquiry::query()->create([
        'project_id' => $project->id, 'name' => 'CSV太郎',
        'email' => 'csv@example.com', 'message' => 'CSV test', 'status' => 'new',
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->get('/api/admin/inquiries/export');

    $response->assertOk();
    $body = $response->streamedContent();
    expect(str_starts_with($body, "\xEF\xBB\xBF"))->toBeTrue();
    expect($body)->toContain('CSV対象')->toContain('csv@example.com');
});

it('exports activity logs as CSV', function () {
    $admin = makeAdmin();
    ActivityLog::query()->create([
        'user_id' => $admin->id, 'action' => 'company.created',
        'subject_type' => 'App\\Models\\Company', 'subject_id' => 1,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->get('/api/admin/activity-logs/export');

    $response->assertOk();
    expect($response->streamedContent())->toContain('company.created');
});
