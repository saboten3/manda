<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectResource;
use App\Models\Favorite;
use App\Models\MaProject;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $projects = MaProject::query()
            ->public()
            ->with(['industry', 'area', 'company'])
            ->whereHas('favorites', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->paginate((int) $request->query('per_page', 12));

        return ProjectResource::collection($projects);
    }

    public function store(Request $request)
    {
        $payload = $request->validate([
            'project_id' => ['required', 'integer', 'exists:ma_projects,id'],
        ]);

        $project = MaProject::query()->public()->findOrFail($payload['project_id']);
        $favorite = Favorite::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'project_id' => $project->id,
        ]);

        return response()->json([
            'message' => 'お気に入りに追加しました。',
            'favorited' => true,
            'favorite_id' => $favorite->id,
        ], 201);
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        abort_unless($favorite->user_id === $request->user()->id, 403);
        $favorite->delete();

        return response()->noContent();
    }

    public function showByProject(Request $request, MaProject $project)
    {
        $favorite = Favorite::query()
            ->where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->first();

        return response()->json([
            'favorited' => (bool) $favorite,
            'favorite_id' => $favorite?->id,
        ]);
    }

    public function destroyByProject(Request $request, MaProject $project)
    {
        Favorite::query()
            ->where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->delete();

        return response()->json(['favorited' => false]);
    }
}
