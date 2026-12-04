<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProgressLogRequest;
use App\Http\Resources\ProgressLogResource;
use App\Models\ResearchItem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProgressLogController extends Controller
{
    use AuthorizesVisibility;

    public function store(StoreProgressLogRequest $request, ResearchItem $item): JsonResponse
    {
        $this->authorizeVisible('view', $item);
        $this->authorize('logProgress', $item);

        $log = $item->progressLogs()->create([
            'user_id' => $request->user()->getKey(),
            'log_date' => $request->validated('log_date'),
            'hours' => $request->validated('hours'),
            'note' => $request->validated('note'),
        ]);

        return ApiResponse::success(
            new ProgressLogResource($log->load('user:id,name,email,role')),
            'Progress logged.',
            201
        );
    }
}
