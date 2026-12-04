<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListResearchItemsRequest;
use App\Http\Requests\StoreResearchItemRequest;
use App\Http\Requests\UpdateResearchItemRequest;
use App\Http\Resources\ResearchItemResource;
use App\Models\ResearchItem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResearchItemController extends Controller
{
    use AuthorizesVisibility;

    private const RELATIONS = [
        'researcher:id,name,email,role',
        'creator:id,name,email,role',
        'papers:id,title,authors,year,venue,doi,url,reading_status,added_by',
    ];

    public function index(ListResearchItemsRequest $request): JsonResponse
    {
        $query = ResearchItem::query()
            ->visibleTo($request->user())
            ->with(self::RELATIONS)
            ->withSum('progressLogs as hours_logged', 'hours')
            ->withCount('progressLogs');

        $query
            ->when($request->validated('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->validated('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->validated('priority'), fn ($q, $priority) => $q->where('priority', $priority))
            ->when($request->validated('researcher_id'), fn ($q, $id) => $q->where('researcher_id', $id))
            ->when($request->validated('search'), function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue());

        $items = $query
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate((int) ($request->validated('per_page') ?? 15));

        return ApiResponse::success(
            ResearchItemResource::collection($items),
            'Research items retrieved.'
        );
    }

    public function store(StoreResearchItemRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->user()->isResearcher()) {
            $data['researcher_id'] = $request->user()->getKey();
        }

        $data['created_by'] = $request->user()->getKey();
        $data['status'] ??= 'planned';
        $data['priority'] ??= 'low';

        if ($data['status'] !== 'blocked') {
            $data['blocked_reason'] = null;
        }

        $item = ResearchItem::query()->create($data);

        return ApiResponse::success(
            new ResearchItemResource($item->load(self::RELATIONS)),
            'Research item created.',
            201
        );
    }

    public function show(Request $request, ResearchItem $item): JsonResponse
    {
        $this->authorizeVisible('view', $item);

        $item->load([
            ...self::RELATIONS,
            'progressLogs.user:id,name,email,role',
        ])->loadSum('progressLogs as hours_logged', 'hours');

        return ApiResponse::success(
            new ResearchItemResource($item),
            'Research item retrieved.'
        );
    }

    public function update(UpdateResearchItemRequest $request, ResearchItem $item): JsonResponse
    {
        $this->authorizeVisible('view', $item);
        $this->authorize('update', $item);

        $data = $request->validated();

        if ($request->user()->isResearcher()) {
            unset($data['researcher_id']);
        }

        if (($data['status'] ?? $item->status) !== 'blocked') {
            $data['blocked_reason'] = null;
        }

        $item->update($data);

        return ApiResponse::success(
            new ResearchItemResource($item->fresh()->load(self::RELATIONS)),
            'Research item updated.'
        );
    }

    public function destroy(Request $request, ResearchItem $item): JsonResponse
    {
        $this->authorizeVisible('view', $item);
        $this->authorize('delete', $item);

        $item->delete();

        return ApiResponse::success(null, 'Research item deleted.');
    }
}
