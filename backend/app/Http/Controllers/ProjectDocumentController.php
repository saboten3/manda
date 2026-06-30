<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectDocumentResource;
use App\Models\DocumentRequest;
use App\Models\MaProject;
use App\Models\ProjectDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectDocumentController extends Controller
{
    public function indexByProject(Request $request, MaProject $project)
    {
        abort_unless($project->is_public && $project->status === MaProject::STATUS_PUBLISHED, 404);

        $documents = $project->documents()
            ->with('uploader:id,name')
            ->where('visibility', ProjectDocument::VISIBILITY_PUBLIC)
            ->latest()
            ->get();

        $userId = $request->user('sanctum')?->id;
        if ($userId) {
            $approvedRestricted = $project->documents()
                ->with('uploader:id,name')
                ->where('visibility', ProjectDocument::VISIBILITY_RESTRICTED)
                ->whereExists(function ($query) use ($userId) {
                    $query->from('document_requests')
                        ->whereColumn('document_requests.project_document_id', 'project_documents.id')
                        ->where('document_requests.user_id', $userId)
                        ->where('document_requests.status', DocumentRequest::STATUS_APPROVED);
                })
                ->get();
            $documents = $documents->concat($approvedRestricted)->values();
        }

        return ProjectDocumentResource::collection($documents);
    }

    public function download(Request $request, ProjectDocument $document): StreamedResponse
    {
        $project = $document->project;
        abort_unless($project, 404);

        if (! $document->isPublic()) {
            $user = $request->user();
            abort_unless($user, 403);

            $approved = DocumentRequest::query()
                ->where('user_id', $user->id)
                ->where('project_document_id', $document->id)
                ->where('status', DocumentRequest::STATUS_APPROVED)
                ->exists();
            abort_unless($approved || $user->isStaff(), 403);
        } else {
            abort_unless($project->is_public && $project->status === MaProject::STATUS_PUBLISHED, 404);
        }

        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->filename, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => "attachment; filename*=UTF-8''".rawurlencode($document->filename),
        ]);
    }
}
