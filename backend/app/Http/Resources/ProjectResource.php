<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'industry' => new IndustryResource($this->whenLoaded('industry')),
            'area' => new AreaResource($this->whenLoaded('area')),
            'company' => [
                'id' => $this->whenLoaded('company', fn () => $this->company->id),
                'name' => $this->whenLoaded('company', fn () => $this->company->name),
            ],
            'sales_amount' => $this->sales_amount,
            'profit_amount' => $this->profit_amount,
            'asking_price' => $this->asking_price,
            'employee_count' => $this->employee_count,
            'transfer_reason' => $this->transfer_reason,
            'is_public' => $this->is_public,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
