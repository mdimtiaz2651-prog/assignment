<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\SyncResearchItemPapersRequest;
use App\Http\Resources\ResearchItemResource;
use App\Models\ResearchItem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ResearchItemPaperController extends Controller
{
    use AuthorizesVisibility;

    public function sync(SyncResearchItemPapersRequest $request, ResearchItem $item): JsonResponse
    {
        $this->authorizeVisible('view', $item);
        $this->authorize('attachPapers', $item);

        $item->papers()->sync($request->validated('papers'));

        return ApiResponse::success(
            new ResearchItemResource($item->fresh()->load([
                'researcher:id,name,email,role',
                'creator:id,name,email,role',
                'papers:id,title,authors,year,venue,doi,url,reading_status,added_by',
            ])),
            'Papers synced.'
        );
    }
}
