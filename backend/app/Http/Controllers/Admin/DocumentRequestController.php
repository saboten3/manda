<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateDocumentRequestStatusRequest;
use App\Http\Resources\DocumentRequestResource;
use App\Models\DocumentRequest;
use App\Support\ActivityLogger;
use App\Support\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DocumentRequestController extends Controller
{
    private const RELATIONS = ['project.industry', 'project.area', 'document', 'approver', 'user'];

    public function index(Request $request)
    {
        Gate::authorize('staff');

        $requests = DocumentRequest::query()
            ->with(self::RELATIONS)
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return DocumentRequestResource::collection($requests);
    }

    public function show(Request $request, DocumentRequest $documentRequest)
    {
        Gate::authorize('staff');

        return new DocumentRequestResource($documentRequest->load(self::RELATIONS));
    }

    public function updateStatus(UpdateDocumentRequestStatusRequest $request, DocumentRequest $documentRequest)
    {
        Gate::authorize('staff');

        $previousStatus = $documentRequest->status;
        $payload = $request->validated();

        $documentRequest->forceFill([
            'status' => $payload['status'],
            'admin_note' => $payload['admin_note'] ?? $documentRequest->admin_note,
            'approved_at' => $payload['status'] === DocumentRequest::STATUS_APPROVED ? now() : null,
            'approved_by_user_id' => $payload['status'] === DocumentRequest::STATUS_APPROVED ? $request->user()->id : null,
        ])->save();

        ActivityLogger::log($request, 'document_request.status_updated', $documentRequest, [
            'previous_status' => $previousStatus,
            'status' => $documentRequest->status,
        ]);

        if ($previousStatus !== $documentRequest->status) {
            NotificationDispatcher::documentRequestStatusChanged(
                $documentRequest->load('user'),
                $previousStatus,
            );
        }

        return new DocumentRequestResource($documentRequest->load(self::RELATIONS));
    }
}
