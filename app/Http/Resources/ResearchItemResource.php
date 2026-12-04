<?php

namespace App\Http\Resources;

use App\Models\ResearchItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ResearchItem */
class ResearchItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'researcher_id' => $this->researcher_id,
            'created_by' => $this->created_by,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->due_date?->toDateString(),
            'blocked_reason' => $this->blocked_reason,
            'is_overdue' => $this->isOverdue(),
            'hours_logged' => $this->when(
                isset($this->hours_logged),
                fn () => round((float) $this->hours_logged, 2)
            ),
            'progress_logs_count' => $this->whenCounted('progressLogs'),
            'researcher' => $this->whenLoaded(
                'researcher',
                fn () => new UserResource($this->researcher)
            ),
            'creator' => $this->whenLoaded(
                'creator',
                fn () => new UserResource($this->creator)
            ),
            'papers' => PaperResource::collection($this->whenLoaded('papers')),
            'progress_logs' => ProgressLogResource::collection($this->whenLoaded('progressLogs')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
