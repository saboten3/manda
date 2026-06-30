<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => (bool) $this->is_admin,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role?->id,
                'slug' => $this->role?->slug,
                'name' => $this->role?->name,
            ]),
            'inquiries_count' => $this->when(isset($this->inquiries_count), $this->inquiries_count),
            'favorites_count' => $this->when(isset($this->favorites_count), $this->favorites_count),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
