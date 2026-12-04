<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\ProgressLog;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        DB::enableQueryLog();
    }

    public function test_research_item_list_query_count_does_not_grow_with_rows(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $researcher = User::factory()->supervisedBy($supervisor)->create();
        $paper = Paper::factory()->addedBy($supervisor)->create();

        $this->makeItems($researcher, $paper, 2);

        Sanctum::actingAs($supervisor);

        DB::flushQueryLog();
        $small = $this->getJson('/api/research-items?per_page=100')->assertOk();
        $smallQueries = count(DB::getQueryLog());

        $this->makeItems($researcher, $paper, 25);

        DB::flushQueryLog();
        $large = $this->getJson('/api/research-items?per_page=100')->assertOk();
        $largeQueries = count(DB::getQueryLog());

        $this->assertCount(2, $small->json('data'));
        $this->assertCount(27, $large->json('data'));
        $this->assertSame($smallQueries, $largeQueries, 'The list endpoint must not issue one query per row.');
        $this->assertLessThanOrEqual(8, $largeQueries);

        $first = $large->json('data.0');
        $this->assertArrayHasKey('researcher', $first);
        $this->assertArrayHasKey('papers', $first);
        $this->assertArrayHasKey('hours_logged', $first);
    }

    public function test_supervisor_dashboard_query_count_does_not_grow_with_researchers(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $paper = Paper::factory()->addedBy($supervisor)->create();

        $first = User::factory()->supervisedBy($supervisor)->create();
        $this->makeItems($first, $paper, 3);

        Sanctum::actingAs($supervisor);

        DB::flushQueryLog();
        $small = $this->getJson('/api/dashboard')->assertOk();
        $smallQueries = count(DB::getQueryLog());

        foreach (range(1, 3) as $index) {
            $researcher = User::factory()->supervisedBy($supervisor)->create();
            $this->makeItems($researcher, $paper, 3);
        }

        DB::flushQueryLog();
        $large = $this->getJson('/api/dashboard')->assertOk();
        $largeQueries = count(DB::getQueryLog());

        $this->assertCount(1, $small->json('data.researchers'));
        $this->assertCount(4, $large->json('data.researchers'));
        $this->assertSame($smallQueries, $largeQueries, 'The supervisor dashboard must eager-load its aggregates.');
        $this->assertLessThanOrEqual(4, $largeQueries);
    }

    private function makeItems(User $researcher, Paper $paper, int $count): void
    {
        $items = ResearchItem::factory()
            ->forResearcher($researcher)
            ->count($count)
            ->create();

        foreach ($items as $item) {
            $item->papers()->attach($paper);

            ProgressLog::factory()->create([
                'research_item_id' => $item->id,
                'user_id' => $researcher->id,
                'log_date' => now()->toDateString(),
                'hours' => 1.5,
            ]);
        }
    }
}
