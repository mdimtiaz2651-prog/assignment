<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaperResource;
use App\Models\Paper;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReadingListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $papers = Paper::query()
            ->visibleTo($request->user())
            ->withCount('researchItems')
            ->orderBy('title')
            ->get();

        $grouped = $papers->groupBy('reading_status');
        $payload = [];

        foreach (Paper::READING_STATUSES as $status) {
            $payload[$status] = PaperResource::collection(
                $grouped->get($status, collect())
            )->resolve($request);
        }

        $payload['totals'] = [
            'to_read' => $grouped->get('to_read', collect())->count(),
            'reading' => $grouped->get('reading', collect())->count(),
            'read' => $grouped->get('read', collect())->count(),
            'all' => $papers->count(),
        ];

        return ApiResponse::success($payload, 'Reading list retrieved.');
    }
}
