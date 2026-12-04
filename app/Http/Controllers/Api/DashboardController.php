<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResearchItemResource;
use App\Http\Resources\UserResource;
use App\Models\Paper;
use App\Models\ProgressLog;
use App\Models\ResearchItem;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return $user->isSupervisor()
            ? $this->supervisorDashboard($request, $user)
            : $this->researcherDashboard($request, $user);
    }

    private function researcherDashboard(Request $request, User $user): JsonResponse
    {
        $statusCounts = array_fill_keys(ResearchItem::STATUSES, 0);

        ResearchItem::query()
            ->visibleTo($user)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->get()
            ->each(function ($row) use (&$statusCounts) {
                $statusCounts[$row->status] = (int) $row->aggregate;
            });

        $hoursLastSevenDays = (float) ProgressLog::query()
            ->where('user_id', $user->getKey())
            ->whereBetween('log_date', [
                now()->subDays(6)->toDateString(),
                now()->toDateString(),
            ])
            ->sum('hours');

        $overdueCount = ResearchItem::query()->visibleTo($user)->overdue()->count();

        $nextDeadlines = ResearchItem::query()
            ->visibleTo($user)
            ->upcoming()
            ->orderBy('due_date')
            ->limit(3)
            ->get();

        $readingTotals = array_fill_keys(Paper::READING_STATUSES, 0);

        Paper::query()
            ->visibleTo($user)
            ->selectRaw('reading_status, count(*) as aggregate')
            ->groupBy('reading_status')
            ->get()
            ->each(function ($row) use (&$readingTotals) {
                $readingTotals[$row->reading_status] = (int) $row->aggregate;
            });

        return ApiResponse::success([
            'role' => $user->role,
            'status_counts' => $statusCounts,
            'hours_last_seven_days' => round($hoursLastSevenDays, 2),
            'overdue_count' => $overdueCount,
            'next_deadlines' => ResearchItemResource::collection($nextDeadlines)->resolve($request),
            'reading_list_totals' => $readingTotals,
        ], 'Dashboard retrieved.');
    }

    private function supervisorDashboard(Request $request, User $user): JsonResponse
    {
        $weekStart = now()->subDays(6)->toDateString();
        $today = now()->toDateString();

        $researchers = User::query()
            ->where('supervisor_id', $user->getKey())
            ->withCount([
                'researchItems as planned_count' => fn ($q) => $q->where('status', 'planned'),
                'researchItems as in_progress_count' => fn ($q) => $q->where('status', 'in_progress'),
                'researchItems as blocked_count' => fn ($q) => $q->where('status', 'blocked'),
                'researchItems as done_count' => fn ($q) => $q->where('status', 'done'),
                'researchItems as overdue_count' => fn ($q) => $q
                    ->where('status', '!=', 'done')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $today),
            ])
            ->withMax('progressLogs as last_progress_log_date', 'log_date')
            ->withSum([
                'progressLogs as hours_last_seven_days' => fn ($q) => $q
                    ->whereBetween('log_date', [$weekStart, $today]),
            ], 'hours')
            ->orderBy('name')
            ->get();

        $rows = $researchers->map(fn (User $researcher) => [
            'researcher' => (new UserResource($researcher))->resolve($request),
            'status_counts' => [
                'planned' => (int) $researcher->planned_count,
                'in_progress' => (int) $researcher->in_progress_count,
                'blocked' => (int) $researcher->blocked_count,
                'done' => (int) $researcher->done_count,
            ],
            'overdue_count' => (int) $researcher->overdue_count,
            'last_progress_log_date' => $researcher->last_progress_log_date,
            'hours_last_seven_days' => round((float) ($researcher->hours_last_seven_days ?? 0), 2),
        ]);

        return ApiResponse::success([
            'role' => $user->role,
            'researchers' => $rows->values(),
        ], 'Dashboard retrieved.');
    }
}
