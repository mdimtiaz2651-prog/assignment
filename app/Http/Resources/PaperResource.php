<?php

namespace App\Http\Resources;

use App\Models\Paper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Paper */
class PaperResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'authors' => $this->authors,
            'year' => $this->year,
            'venue' => $this->venue,
            'doi' => $this->doi,
            'url' => $this->url,
            'reading_status' => $this->reading_status,
            'added_by' => $this->added_by,
            'added_by_user' => $this->whenLoaded(
                'addedBy',
                fn () => new UserResource($this->addedBy)
            ),
            'research_items_count' => $this->whenCounted('researchItems'),
            'pivot' => $this->whenPivotLoaded('paper_research_item', fn () => [
                'attached_at' => $this->pivot->created_at?->toIso8601String(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
