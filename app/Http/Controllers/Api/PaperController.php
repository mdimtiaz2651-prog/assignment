<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListPapersRequest;
use App\Http\Requests\StorePaperRequest;
use App\Http\Requests\UpdatePaperRequest;
use App\Http\Resources\PaperResource;
use App\Models\Paper;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaperController extends Controller
{
    use AuthorizesVisibility;

    public function index(ListPapersRequest $request): JsonResponse
    {
        $query = Paper::query()
            ->visibleTo($request->user())
            ->with('addedBy:id,name,email,role')
            ->withCount('researchItems');

        $query
            ->when($request->validated('reading_status'), fn ($q, $status) => $q->where('reading_status', $status))
            ->when($request->validated('search'), function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('authors', 'like', '%'.$search.'%')
                        ->orWhere('venue', 'like', '%'.$search.'%');
                });
            });

        $papers = $query->orderBy('title')->paginate((int) ($request->validated('per_page') ?? 15));

        return ApiResponse::success(
            PaperResource::collection($papers),
            'Papers retrieved.'
        );
    }

    public function store(StorePaperRequest $request): JsonResponse
    {
        $paper = Paper::query()->create([
            ...$request->validated(),
            'added_by' => $request->user()->getKey(),
        ]);

        return ApiResponse::success(
            new PaperResource($paper->load('addedBy:id,name,email,role')),
            'Paper added.',
            201
        );
    }

    public function show(Request $request, Paper $paper): JsonResponse
    {
        $this->authorizeVisible('view', $paper);

        $paper->load('addedBy:id,name,email,role')->loadCount('researchItems');

        return ApiResponse::success(
            new PaperResource($paper),
            'Paper retrieved.'
        );
    }

    public function update(UpdatePaperRequest $request, Paper $paper): JsonResponse
    {
        $this->authorizeVisible('view', $paper);
        $this->authorize('update', $paper);

        $paper->update($request->validated());

        return ApiResponse::success(
            new PaperResource($paper->fresh()->load('addedBy:id,name,email,role')),
            'Paper updated.'
        );
    }
}
