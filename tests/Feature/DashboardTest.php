<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\ProgressLog;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_researcher_dashboard_returns_their_own_figures(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $researcher = User::factory()->supervisedBy($supervisor)->create();
        $other = User::factory()->supervisedBy($supervisor)->create();

        ResearchItem::factory()->forResearcher($researcher)->status('planned')->create([
            'due_date' => now()->addDays(30)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->status('in_progress')->create([
            'due_date' => now()->addDays(30)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->status('done')->create([
            'due_date' => now()->subDays(30)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->create([
            'status' => 'in_progress',
            'due_date' => now()->subDay()->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->create([
            'status' => 'planned',
            'due_date' => now()->addDay()->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->create([
            'status' => 'planned',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->create([
            'status' => 'planned',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($researcher)->create([
            'status' => 'planned',
            'due_date' => now()->addDays(9)->toDateString(),
        ]);

        ResearchItem::factory()->forResearcher($other)->status('blocked')->create();

        ProgressLog::factory()->create([
            'research_item_id' => ResearchItem::query()->where('researcher_id', $researcher->id)->first()->id,
            'user_id' => $researcher->id,
            'log_date' => now()->subDays(2)->toDateString(),
            'hours' => 2.5,
        ]);
        ProgressLog::factory()->create([
            'research_item_id' => ResearchItem::query()->where('researcher_id', $researcher->id)->first()->id,
            'user_id' => $researcher->id,
            'log_date' => now()->subDays(20)->toDateString(),
            'hours' => 9,
        ]);

        Paper::factory()->addedBy($researcher)->readingStatus('to_read')->count(2)->create();
        Paper::factory()->addedBy($researcher)->readingStatus('read')->create();
        Paper::factory()->addedBy($other)->readingStatus('reading')->create();

        Sanctum::actingAs($researcher);

        $response = $this->getJson('/api/dashboard')->assertOk();

        $response->assertJsonPath('data.role', 'researcher');
        $this->assertSame(5, $response->json('data.status_counts.planned'));
        $this->assertSame(2, $response->json('data.status_counts.in_progress'));
        $this->assertSame(1, $response->json('data.status_counts.done'));
        $this->assertSame(0, $response->json('data.status_counts.blocked'));
        $this->assertSame(2.5, $response->json('data.hours_last_seven_days'));
        $this->assertSame(1, $response->json('data.overdue_count'));
        $this->assertCount(3, $response->json('data.next_deadlines'));
        $this->assertSame(
            now()->addDay()->toDateString(),
            $response->json('data.next_deadlines.0.due_date')
        );
        $this->assertSame(2, $response->json('data.reading_list_totals.to_read'));
        $this->assertSame(1, $response->json('data.reading_list_totals.read'));
        $this->assertSame(0, $response->json('data.reading_list_totals.reading'));
    }

    public function test_supervisor_dashboard_has_one_row_per_own_researcher_only(): void
    {
        $supervisorA = User::factory()->supervisor()->create();
        $supervisorB = User::factory()->supervisor()->create();
        $a1 = User::factory()->supervisedBy($supervisorA)->create(['name' => 'A One']);
        $a2 = User::factory()->supervisedBy($supervisorA)->create(['name' => 'A Two']);
        $b1 = User::factory()->supervisedBy($supervisorB)->create(['name' => 'B One']);

        ResearchItem::factory()->forResearcher($a1)->status('planned')->create([
            'due_date' => now()->addDays(20)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($a1)->status('done')->create([
            'due_date' => now()->subDays(20)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($a1)->create([
            'status' => 'in_progress',
            'due_date' => now()->subDays(2)->toDateString(),
        ]);
        ResearchItem::factory()->forResearcher($a2)->status('blocked')->create([
            'blocked_reason' => 'Waiting on data',
        ]);
        ResearchItem::factory()->forResearcher($b1)->status('planned')->create();

        ProgressLog::factory()->create([
            'research_item_id' => ResearchItem::query()->where('researcher_id', $a1->id)->first()->id,
            'user_id' => $a1->id,
            'log_date' => now()->subDay()->toDateString(),
            'hours' => 3,
        ]);

        Sanctum::actingAs($supervisorA);

        $response = $this->getJson('/api/dashboard')->assertOk();

        $response->assertJsonPath('data.role', 'supervisor');
        $rows = collect($response->json('data.researchers'));

        $this->assertCount(2, $rows);
        $this->assertEqualsCanonicalizing(
            ['A One', 'A Two'],
            $rows->pluck('researcher.name')->all()
        );
        $this->assertNotContains('B One', $rows->pluck('researcher.name')->all());

        $rowA1 = $rows->firstWhere('researcher.name', 'A One');
        $this->assertSame(1, $rowA1['status_counts']['planned']);
        $this->assertSame(1, $rowA1['status_counts']['in_progress']);
        $this->assertSame(1, $rowA1['status_counts']['done']);
        $this->assertSame(1, $rowA1['overdue_count']);
        $this->assertSame(now()->subDay()->toDateString(), $rowA1['last_progress_log_date']);
        $this->assertSame(3.0, (float) $rowA1['hours_last_seven_days']);
    }
}
