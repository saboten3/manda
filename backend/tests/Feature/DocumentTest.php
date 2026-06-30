<?php

use App\Models\Company;
use App\Models\DocumentRequest;
use App\Models\MaProject;
use App\Models\ProjectDocument;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function project(): MaProject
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

it('allows admin to upload a restricted document', function () {
    $admin = makeAdmin();
    $project = project();

    $file = UploadedFile::fake()->create('IM.pdf', 100, 'application/pdf');

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson("/api/admin/projects/{$project->id}/documents", [
            'title' => 'IM資料',
            'visibility' => 'restricted',
            'file' => $file,
        ]);

    $response->assertCreated()->assertJsonPath('data.visibility', 'restricted');

    $document = ProjectDocument::query()->first();
    expect($document)->not->toBeNull();
    Storage::disk('local')->assertExists($document->path);
});

it('rejects unauthenticated upload', function () {
    $project = project();
    $file = UploadedFile::fake()->create('IM.pdf', 50, 'application/pdf');

    $this->postJson("/api/admin/projects/{$project->id}/documents", [
        'title' => 'IM資料', 'visibility' => 'restricted', 'file' => $file,
    ])->assertUnauthorized();
});

it('returns only public docs to anonymous request', function () {
    $admin = makeAdmin();
    $project = project();
    ProjectDocument::query()->create([
        'project_id' => $project->id, 'uploaded_by_user_id' => $admin->id,
        'title' => '公開', 'filename' => 'a.pdf', 'path' => 'a', 'mime_type' => 'application/pdf',
        'file_size' => 1, 'visibility' => 'public',
    ]);
    ProjectDocument::query()->create([
        'project_id' => $project->id, 'uploaded_by_user_id' => $admin->id,
        'title' => '制限', 'filename' => 'b.pdf', 'path' => 'b', 'mime_type' => 'application/pdf',
        'file_size' => 1, 'visibility' => 'restricted',
    ]);

    $this->getJson("/api/projects/{$project->id}/documents")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.visibility', 'public');
});

it('blocks restricted download until request is approved', function () {
    $admin = makeAdmin();
    $member = makeMember();
    $project = project();

    Storage::disk('local')->put('docs/a.pdf', '%PDF-1.4');
    $doc = ProjectDocument::query()->create([
        'project_id' => $project->id, 'uploaded_by_user_id' => $admin->id,
        'title' => '制限資料', 'filename' => 'a.pdf', 'path' => 'docs/a.pdf',
        'mime_type' => 'application/pdf', 'file_size' => 8, 'visibility' => 'restricted',
    ]);

    // member can't download yet
    $this->actingAs($member, 'sanctum')
        ->get("/api/documents/{$doc->id}/download")
        ->assertForbidden();

    // submit document request
    $request = $this->actingAs($member, 'sanctum')
        ->postJson('/api/document-requests', [
            'project_id' => $project->id,
            'project_document_id' => $doc->id,
            'name' => '依頼者', 'email' => 'req@example.com',
        ])->assertCreated();

    expect(UserNotification::query()->where('user_id', $admin->id)->where('type', 'document_request.created')->count())->toBe(1);

    // admin approves
    $reqId = $request->json('data.id');
    $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/admin/document-requests/{$reqId}/status", ['status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect(DocumentRequest::query()->find($reqId)->approved_at)->not->toBeNull();
    expect(UserNotification::query()->where('user_id', $member->id)->where('type', 'document_request.status_updated')->count())->toBe(1);

    // member can now download
    $this->actingAs($member, 'sanctum')
        ->get("/api/documents/{$doc->id}/download")
        ->assertOk();
});

it('staff can always download', function () {
    $admin = makeAdmin();
    $project = project();
    Storage::disk('local')->put('docs/staff.pdf', '%PDF-1.4');
    $doc = ProjectDocument::query()->create([
        'project_id' => $project->id, 'uploaded_by_user_id' => $admin->id,
        'title' => '内部', 'filename' => 'staff.pdf', 'path' => 'docs/staff.pdf',
        'mime_type' => 'application/pdf', 'file_size' => 8, 'visibility' => 'restricted',
    ]);

    $this->actingAs($admin, 'sanctum')
        ->get("/api/documents/{$doc->id}/download")
        ->assertOk();
});
