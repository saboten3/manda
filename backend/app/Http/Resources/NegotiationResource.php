<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NegotiationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'inquiry_id' => $this->inquiry_id,
            'status' => $this->status,
            'note' => $this->note,
            'last_contacted_at' => $this->last_contacted_at?->toISOString(),
            'project' => new ProjectResource($this->whenLoaded('project')),
            'buyer' => $this->whenLoaded('buyer', fn () => [
                'id' => $this->buyer?->id,
                'name' => $this->buyer?->name,
                'email' => $this->buyer?->email,
            ]),
            'seller_company' => $this->whenLoaded('sellerCompany', fn () => [
                'id' => $this->sellerCompany?->id,
                'name' => $this->sellerCompany?->name,
            ]),
            'staff' => $this->whenLoaded('staff', fn () => [
                'id' => $this->staff?->id,
                'name' => $this->staff?->name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
