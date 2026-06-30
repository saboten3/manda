<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'project_document_id' => $this->project_document_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company_name' => $this->company_name,
            'message' => $this->message,
            'status' => $this->status,
            'approved_at' => $this->approved_at?->toISOString(),
            'admin_note' => $this->admin_note,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'document' => new ProjectDocumentResource($this->whenLoaded('document')),
            'approver' => $this->whenLoaded('approver', fn () => [
                'id' => $this->approver?->id,
                'name' => $this->approver?->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
