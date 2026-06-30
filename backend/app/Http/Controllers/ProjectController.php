<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectIndexRequest;
use App\Http\Resources\ProjectResource;
use App\Models\MaProject;

class ProjectController extends Controller
{
    public function index(ProjectIndexRequest $request)
    {
        $filters = $request->validated();

        $projects = MaProject::query()
            ->public()
            ->with(['industry', 'area', 'company'])
            ->when($filters['keyword'] ?? null, function ($query, string $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                });
            })
            ->when($filters['industry_id'] ?? null, fn ($query, int $id) => $query->where('industry_id', $id))
            ->when($filters['area_id'] ?? null, fn ($query, int $id) => $query->where('area_id', $id))
            ->when($filters['sales_min'] ?? null, fn ($query, int $value) => $query->where('sales_amount', '>=', $value))
            ->when($filters['sales_max'] ?? null, fn ($query, int $value) => $query->where('sales_amount', '<=', $value))
            ->when($filters['price_min'] ?? null, fn ($query, int $value) => $query->where('asking_price', '>=', $value))
            ->when($filters['price_max'] ?? null, fn ($query, int $value) => $query->where('asking_price', '<=', $value))
            ->latest()
            ->paginate($filters['per_page'] ?? 12);

        return ProjectResource::collection($projects);
    }

    public function show(MaProject $project)
    {
        abort_unless($project->is_public && $project->status === MaProject::STATUS_PUBLISHED, 404);

        return new ProjectResource($project->load(['industry', 'area', 'company']));
    }
}
