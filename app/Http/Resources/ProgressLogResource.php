<?php

namespace App\Http\Resources;

use App\Models\ProgressLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProgressLog */
class ProgressLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'research_item_id' => $this->research_item_id,
            'user_id' => $this->user_id,
            'log_date' => $this->log_date?->toDateString(),
            'hours' => (float) $this->hours,
            'note' => $this->note,
            'user' => $this->whenLoaded(
                'user',
                fn () => new UserResource($this->user)
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
