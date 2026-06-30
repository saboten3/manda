<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'representative_name' => $this->representative_name,
            'email' => $this->when((bool) $request->user()?->is_admin, $this->email),
            'phone' => $this->when((bool) $request->user()?->is_admin, $this->phone),
            'address' => $this->when((bool) $request->user()?->is_admin, $this->address),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
