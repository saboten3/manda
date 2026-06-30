<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadProjectDocumentRequest;
use App\Http\Resources\ProjectDocumentResource;
use App\Models\MaProject;
use App\Models\ProjectDocument;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectDocumentController extends Controller
{
    public function index(Request $request, MaProject $project)
    {
        Gate::authorize('staff');

        $documents = $project->documents()->with('uploader')->latest()->get();

        return ProjectDocumentResource::collection($documents);
    }

    public function store(UploadProjectDocumentRequest $request, MaProject $project)
    {
        Gate::authorize('staff');

        $file = $request->file('file');
        $stored = $file->store("documents/project-{$project->id}", 'local');

        $document = ProjectDocument::query()->create([
            'project_id' => $project->id,
            'uploaded_by_user_id' => $request->user()->id,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'filename' => $file->getClientOriginalName(),
            'path' => $stored,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'visibility' => $request->input('visibility'),
        ]);

        ActivityLogger::log($request, 'document.uploaded', $document, [
            'filename' => $document->filename,
            'visibility' => $document->visibility,
        ]);

        return (new ProjectDocumentResource($document->load('uploader')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, MaProject $project, ProjectDocument $document)
    {
        Gate::authorize('staff');
        abort_unless($document->project_id === $project->id, 404);

        Storage::disk('local')->delete($document->path);
        ActivityLogger::log($request, 'document.deleted', $document, [
            'filename' => $document->filename,
        ]);
        $document->delete();

        return response()->noContent();
    }

    public function download(Request $request, MaProject $project, ProjectDocument $document): StreamedResponse
    {
        Gate::authorize('staff');
        abort_unless($document->project_id === $project->id, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        $downloadName = Str::ascii($document->filename) ?: $document->filename;

        return Storage::disk('local')->download($document->path, $document->filename, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => "attachment; filename=\"{$downloadName}\"; filename*=UTF-8''".rawurlencode($document->filename),
        ]);
    }
}
