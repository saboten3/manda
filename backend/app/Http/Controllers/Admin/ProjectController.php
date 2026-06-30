<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectIndexRequest;
use App\Http\Requests\UpsertProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\MaProject;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(ProjectIndexRequest $request)
    {
        Gate::authorize('viewAny', MaProject::class);

        $filters = $request->validated();
        $projects = MaProject::query()
            ->with(['industry', 'area', 'company'])
            ->when($filters['keyword'] ?? null, function ($query, string $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 20);

        return ProjectResource::collection($projects);
    }

    public function store(UpsertProjectRequest $request)
    {
        Gate::authorize('create', MaProject::class);

        $project = MaProject::query()->create($request->validated());
        ActivityLogger::log($request, 'project.created', $project);

        return (new ProjectResource($project->load(['industry', 'area', 'company'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, MaProject $project)
    {
        Gate::authorize('view', $project);

        return new ProjectResource($project->load(['industry', 'area', 'company']));
    }

    public function update(UpsertProjectRequest $request, MaProject $project)
    {
        Gate::authorize('update', $project);

        $project->update($request->validated());
        ActivityLogger::log($request, 'project.updated', $project);

        return new ProjectResource($project->load(['industry', 'area', 'company']));
    }

    public function destroy(Request $request, MaProject $project)
    {
        Gate::authorize('delete', $project);

        ActivityLogger::log($request, 'project.deleted', $project, ['title' => $project->title]);
        $project->delete();

        return response()->noContent();
    }

}
