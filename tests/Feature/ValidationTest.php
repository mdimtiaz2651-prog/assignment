<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private User $researcher;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->supervisor = User::factory()->supervisor()->create();
        $this->researcher = User::factory()->supervisedBy($this->supervisor)->create();
    }

    public function test_enumerated_columns_are_constrained(): void
    {
        Sanctum::actingAs($this->supervisor);

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Bad type',
            'type' => 'podcast',
        ])->assertStatus(422)->assertJsonValidationErrors('type');

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Bad status',
            'type' => 'reading',
            'status' => 'archived',
        ])->assertStatus(422)->assertJsonValidationErrors('status');

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Bad priority',
            'type' => 'reading',
            'priority' => 'urgent',
        ])->assertStatus(422)->assertJsonValidationErrors('priority');

        $this->postJson('/api/papers', [
            'title' => 'Bad paper',
            'authors' => 'A. Author',
            'year' => 2024,
            'venue' => 'ICML',
            'reading_status' => 'skimmed',
        ])->assertStatus(422)->assertJsonValidationErrors('reading_status');
    }

    public function test_due_date_must_be_a_real_date_and_not_in_the_past(): void
    {
        Sanctum::actingAs($this->supervisor);

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Past',
            'type' => 'reading',
            'due_date' => now()->subDay()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors('due_date');

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Not a date',
            'type' => 'reading',
            'due_date' => 'tomorrow-ish',
        ])->assertStatus(422)->assertJsonValidationErrors('due_date');
    }

    public function test_researcher_id_must_exist_and_be_a_researcher(): void
    {
        Sanctum::actingAs($this->supervisor);

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->supervisor->id,
            'title' => 'Supervisor target',
            'type' => 'reading',
        ])->assertStatus(422)->assertJsonValidationErrors('researcher_id');

        $this->postJson('/api/research-items', [
            'researcher_id' => 99999,
            'title' => 'Missing target',
            'type' => 'reading',
        ])->assertStatus(422)->assertJsonValidationErrors('researcher_id');
    }

    public function test_blocked_item_requires_a_reason_on_create_and_update(): void
    {
        Sanctum::actingAs($this->supervisor);

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Blocked without reason',
            'type' => 'experiment',
            'status' => 'blocked',
        ])->assertStatus(422)->assertJsonValidationErrors('blocked_reason');

        $item = ResearchItem::factory()->forResearcher($this->researcher)->status('planned')->create();

        $this->putJson('/api/research-items/'.$item->id, [
            'status' => 'blocked',
        ])->assertStatus(422)->assertJsonValidationErrors('blocked_reason');

        $this->putJson('/api/research-items/'.$item->id, [
            'status' => 'blocked',
            'blocked_reason' => 'Waiting for lab access',
        ])->assertOk()->assertJsonPath('data.blocked_reason', 'Waiting for lab access');

        $this->putJson('/api/research-items/'.$item->id, [
            'status' => 'planned',
        ])->assertOk()->assertJsonPath('data.blocked_reason', null);
    }

    public function test_progress_log_values_are_validated(): void
    {
        $item = ResearchItem::factory()->forResearcher($this->researcher)->create();

        Sanctum::actingAs($this->researcher);

        $this->postJson('/api/research-items/'.$item->id.'/logs', [
            'log_date' => now()->toDateString(),
            'hours' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('hours');

        $this->postJson('/api/research-items/'.$item->id.'/logs', [
            'log_date' => now()->toDateString(),
            'hours' => 25,
        ])->assertStatus(422)->assertJsonValidationErrors('hours');

        $this->postJson('/api/research-items/'.$item->id.'/logs', [
            'log_date' => now()->addDay()->toDateString(),
            'hours' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('log_date');
    }

    public function test_paper_doi_must_be_unique_but_ignores_itself_on_update(): void
    {
        $first = Paper::factory()->addedBy($this->supervisor)->create(['doi' => '10.1000/unique']);
        $second = Paper::factory()->addedBy($this->supervisor)->create(['doi' => '10.1000/second']);

        Sanctum::actingAs($this->supervisor);

        $this->postJson('/api/papers', [
            'title' => 'Duplicate DOI',
            'authors' => 'A. Author',
            'year' => 2024,
            'venue' => 'ICML',
            'doi' => '10.1000/unique',
            'reading_status' => 'to_read',
        ])->assertStatus(422)->assertJsonValidationErrors('doi');

        $this->putJson('/api/papers/'.$first->id, [
            'doi' => '10.1000/unique',
            'reading_status' => 'reading',
        ])->assertOk();

        $this->putJson('/api/papers/'.$first->id, [
            'doi' => '10.1000/second',
        ])->assertStatus(422)->assertJsonValidationErrors('doi');
    }

    public function test_honest_status_codes_for_read_create_update_delete_and_missing(): void
    {
        Sanctum::actingAs($this->supervisor);

        $created = $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcher->id,
            'title' => 'Status codes',
            'type' => 'writing',
        ])->assertCreated();

        $id = $created->json('data.id');

        $this->getJson('/api/research-items/'.$id)->assertOk();
        $this->putJson('/api/research-items/'.$id, ['title' => 'Updated'])->assertOk();
        $this->deleteJson('/api/research-items/'.$id)->assertOk();
        $this->getJson('/api/research-items/'.$id)->assertStatus(404);
    }
}
