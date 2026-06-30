<?php

use App\Models\Company;
use App\Models\MaProject;

beforeEach(fn () => seedReferenceData());

it('lists only public + published projects', function () {
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => true, 'status' => MaProject::STATUS_PUBLISHED,
    ]);
    MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => false, 'status' => MaProject::STATUS_PUBLISHED,
    ]);
    MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => true, 'status' => MaProject::STATUS_DRAFT,
    ]);

    $this->getJson('/api/projects')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('filters by industry and keyword', function () {
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    MaProject::factory()->for($company)->create([
        'title' => 'SaaS事業の譲渡', 'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => true, 'status' => MaProject::STATUS_PUBLISHED,
    ]);
    MaProject::factory()->for($company)->create([
        'title' => '製造業', 'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => true, 'status' => MaProject::STATUS_PUBLISHED,
    ]);

    $this->getJson('/api/projects?keyword=SaaS')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'SaaS事業の譲渡');
});

it('returns 404 for non-public project', function () {
    $refs = seedReferenceData();
    $company = Company::factory()->create();
    $project = MaProject::factory()->for($company)->create([
        'industry_id' => $refs['industry']->id, 'area_id' => $refs['area']->id,
        'is_public' => false, 'status' => MaProject::STATUS_DRAFT,
    ]);

    $this->getJson('/api/projects/'.$project->id)->assertNotFound();
});
