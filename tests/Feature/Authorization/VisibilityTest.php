<?php

namespace Tests\Feature\Authorization;

use App\Models\Paper;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisorA;

    private User $supervisorB;

    private User $researcherA1;

    private User $researcherA2;

    private User $researcherB1;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->supervisorA = User::factory()->supervisor()->create(['name' => 'Supervisor A']);
        $this->supervisorB = User::factory()->supervisor()->create(['name' => 'Supervisor B']);
        $this->researcherA1 = User::factory()->supervisedBy($this->supervisorA)->create(['name' => 'Researcher A1']);
        $this->researcherA2 = User::factory()->supervisedBy($this->supervisorA)->create(['name' => 'Researcher A2']);
        $this->researcherB1 = User::factory()->supervisedBy($this->supervisorB)->create(['name' => 'Researcher B1']);
    }

    public function test_researcher_list_contains_only_their_own_items(): void
    {
        $own = ResearchItem::factory()->forResearcher($this->researcherA1)->create();
        ResearchItem::factory()->forResearcher($this->researcherA2)->create();
        ResearchItem::factory()->forResearcher($this->researcherB1)->create();

        Sanctum::actingAs($this->researcherA1);

        $response = $this->getJson('/api/research-items?per_page=100')->assertOk();

        $this->assertSame([$own->id], array_column($response->json('data'), 'id'));
    }

    public function test_supervisor_sees_only_their_own_researchers_items(): void
    {
        $a1 = ResearchItem::factory()->forResearcher($this->researcherA1)->create();
        $a2 = ResearchItem::factory()->forResearcher($this->researcherA2)->create();
        $b1 = ResearchItem::factory()->forResearcher($this->researcherB1)->create();

        Sanctum::actingAs($this->supervisorA);
        $ids = array_column(
            $this->getJson('/api/research-items?per_page=100')->assertOk()->json('data'),
            'id'
        );
        sort($ids);
        $expected = [$a1->id, $a2->id];
        sort($expected);
        $this->assertSame($expected, $ids);
        $this->assertNotContains($b1->id, $ids);

        Sanctum::actingAs($this->supervisorB);
        $idsB = array_column(
            $this->getJson('/api/research-items?per_page=100')->assertOk()->json('data'),
            'id'
        );
        $this->assertSame([$b1->id], $idsB);
    }

    public function test_researcher_gets_404_for_another_researchers_item(): void
    {
        $other = ResearchItem::factory()->forResearcher($this->researcherA2)->create();

        Sanctum::actingAs($this->researcherA1);

        $this->getJson('/api/research-items/'.$other->id)
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'NOT_FOUND');

        $this->putJson('/api/research-items/'.$other->id, ['title' => 'stolen'])
            ->assertStatus(404);

        // Visibility is checked before validation, so an invalid payload
        // cannot be used to distinguish an existing foreign row from a 404.
        $this->putJson('/api/research-items/'.$other->id, ['type' => 'not-a-type'])
            ->assertStatus(404);
    }

    public function test_researcher_create_ignores_a_supplied_researcher_id(): void
    {
        Sanctum::actingAs($this->researcherA1);

        $response = $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcherB1->id,
            'title' => 'My own experiment',
            'type' => 'experiment',
            'status' => 'planned',
            'priority' => 'medium',
        ])->assertCreated();

        $this->assertSame($this->researcherA1->id, $response->json('data.researcher_id'));
        $this->assertSame($this->researcherA1->id, $response->json('data.created_by'));
        $this->assertDatabaseHas('research_items', [
            'id' => $response->json('data.id'),
            'researcher_id' => $this->researcherA1->id,
            'created_by' => $this->researcherA1->id,
        ]);
    }

    public function test_researcher_update_cannot_change_ownership(): void
    {
        $item = ResearchItem::factory()->forResearcher($this->researcherA1)->create();

        Sanctum::actingAs($this->researcherA1);

        $this->putJson('/api/research-items/'.$item->id, [
            'title' => 'Renamed',
            'researcher_id' => $this->researcherB1->id,
        ])->assertOk();

        $item->refresh();
        $this->assertSame('Renamed', $item->title);
        $this->assertSame($this->researcherA1->id, $item->researcher_id);
    }

    public function test_researcher_deletes_only_items_they_created(): void
    {
        $createdBySupervisor = ResearchItem::factory()
            ->forResearcher($this->researcherA1, $this->supervisorA)
            ->create();
        $createdBySelf = ResearchItem::factory()->forResearcher($this->researcherA1)->create();

        Sanctum::actingAs($this->researcherA1);

        $this->deleteJson('/api/research-items/'.$createdBySupervisor->id)
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->deleteJson('/api/research-items/'.$createdBySelf->id)->assertOk();
        $this->assertDatabaseMissing('research_items', ['id' => $createdBySelf->id]);
    }

    public function test_supervisor_can_manage_own_researchers_items_but_not_others(): void
    {
        $own = ResearchItem::factory()->forResearcher($this->researcherA2)->create();
        $foreign = ResearchItem::factory()->forResearcher($this->researcherB1)->create();

        Sanctum::actingAs($this->supervisorA);

        $this->putJson('/api/research-items/'.$own->id, ['priority' => 'high'])->assertOk();
        $this->deleteJson('/api/research-items/'.$own->id)->assertOk();

        $this->putJson('/api/research-items/'.$foreign->id, ['priority' => 'high'])
            ->assertStatus(404);
        $this->deleteJson('/api/research-items/'.$foreign->id)->assertStatus(404);
    }

    public function test_supervisor_can_create_only_for_their_own_researchers(): void
    {
        Sanctum::actingAs($this->supervisorA);

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcherA1->id,
            'title' => 'Supervised task',
            'type' => 'reading',
        ])->assertCreated();

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->researcherB1->id,
            'title' => 'Not allowed',
            'type' => 'reading',
        ])->assertStatus(422)->assertJsonValidationErrors('researcher_id');

        $this->postJson('/api/research-items', [
            'researcher_id' => $this->supervisorB->id,
            'title' => 'Not a researcher',
            'type' => 'reading',
        ])->assertStatus(422)->assertJsonValidationErrors('researcher_id');
    }

    public function test_supervisor_cannot_log_progress_but_researcher_can(): void
    {
        $item = ResearchItem::factory()->forResearcher($this->researcherA1)->create();

        Sanctum::actingAs($this->supervisorA);
        $this->postJson('/api/research-items/'.$item->id.'/logs', [
            'log_date' => now()->toDateString(),
            'hours' => 2,
        ])->assertStatus(403);

        Sanctum::actingAs($this->researcherA1);
        $this->postJson('/api/research-items/'.$item->id.'/logs', [
            'log_date' => now()->toDateString(),
            'hours' => 2,
        ])->assertCreated()->assertJsonPath('data.hours', 2);

        $foreign = ResearchItem::factory()->forResearcher($this->researcherB1)->create();
        $this->postJson('/api/research-items/'.$foreign->id.'/logs', [
            'log_date' => now()->toDateString(),
            'hours' => 2,
        ])->assertStatus(404);
    }

    public function test_papers_are_scoped_to_the_adder_and_attachments_are_checked(): void
    {
        $ownPaper = Paper::factory()->addedBy($this->researcherA1)->create();
        $foreignPaper = Paper::factory()->addedBy($this->researcherB1)->create();
        $item = ResearchItem::factory()->forResearcher($this->researcherA1)->create();

        Sanctum::actingAs($this->researcherA1);

        $ids = array_column(
            $this->getJson('/api/papers?per_page=100')->assertOk()->json('data'),
            'id'
        );
        $this->assertSame([$ownPaper->id], $ids);

        $this->putJson('/api/papers/'.$foreignPaper->id, ['reading_status' => 'read'])
            ->assertStatus(404);

        $this->postJson('/api/research-items/'.$item->id.'/papers', [
            'papers' => [$foreignPaper->id],
        ])->assertStatus(422)->assertJsonValidationErrors('papers.0');

        $this->postJson('/api/research-items/'.$item->id.'/papers', [
            'papers' => [$ownPaper->id],
        ])->assertOk();

        $this->assertDatabaseHas('paper_research_item', [
            'paper_id' => $ownPaper->id,
            'research_item_id' => $item->id,
        ]);
    }

    public function test_researcher_cannot_attach_papers_to_another_researchers_item(): void
    {
        $paper = Paper::factory()->addedBy($this->researcherA1)->create();
        $foreignItem = ResearchItem::factory()->forResearcher($this->researcherB1)->create();

        Sanctum::actingAs($this->researcherA1);

        $this->postJson('/api/research-items/'.$foreignItem->id.'/papers', [
            'papers' => [$paper->id],
        ])->assertStatus(404);
    }

    public function test_reading_list_groups_only_the_callers_papers(): void
    {
        Paper::factory()->addedBy($this->researcherA1)->readingStatus('to_read')->count(2)->create();
        Paper::factory()->addedBy($this->researcherA1)->readingStatus('read')->create();
        Paper::factory()->addedBy($this->researcherB1)->readingStatus('reading')->create();

        Sanctum::actingAs($this->researcherA1);

        $response = $this->getJson('/api/reading-list')->assertOk();

        $this->assertCount(2, $response->json('data.to_read'));
        $this->assertCount(1, $response->json('data.read'));
        $this->assertCount(0, $response->json('data.reading'));
        $this->assertSame(3, $response->json('data.totals.all'));
    }
}
