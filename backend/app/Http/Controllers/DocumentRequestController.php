<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequestRequest;
use App\Http\Resources\DocumentRequestResource;
use App\Models\DocumentRequest;
use App\Models\MaProject;
use App\Models\ProjectDocument;
use App\Support\NotificationDispatcher;
use Illuminate\Http\Request;

class DocumentRequestController extends Controller
{
    public function store(StoreDocumentRequestRequest $request)
    {
        $payload = $request->validated();

        $project = MaProject::query()->public()->findOrFail($payload['project_id']);
        if (! empty($payload['project_document_id'])) {
            $document = ProjectDocument::query()->findOrFail($payload['project_document_id']);
            abort_unless($document->project_id === $project->id, 422);
        }

        $documentRequest = DocumentRequest::query()->create([
            ...$payload,
            'project_id' => $project->id,
            'user_id' => $request->user('sanctum')?->id,
            'status' => DocumentRequest::STATUS_PENDING,
        ]);

        NotificationDispatcher::documentRequestCreated($documentRequest->load('project'));

        return (new DocumentRequestResource($documentRequest))
            ->response()
            ->setStatusCode(201);
    }

    public function mine(Request $request)
    {
        $requests = DocumentRequest::query()
            ->with(['project.industry', 'project.area', 'document'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return DocumentRequestResource::collection($requests);
    }
}
