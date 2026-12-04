<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'phone' => $this->phone,
            'supervisor_id' => $this->supervisor_id,
            'supervisor' => $this->whenLoaded(
                'supervisor',
                fn () => new self($this->supervisor)
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
