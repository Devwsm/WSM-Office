<?php

namespace Tests\Feature\Budget;

use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Anggaran dasar: CRUD, sisa negatif saat melebihi anggaran, validasi, dan akses.
 */
class BudgetEntryTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->disk = Storage::fake('local');
        Storage::fake('public');
        $this->p = $this->company();
    }

    public function test_budget_crud_and_overspend_shows_a_negative_remaining(): void
    {
        $project = Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        $kanaya = $this->actingAs($this->p['manajer']);

        $kanaya->get(route('dashboard.budget.index'))->assertOk();
        $kanaya->get(route('dashboard.budget.create'))->assertOk();
        $kanaya->post(route('dashboard.budget.store'), ['project_id' => $project->id, 'category' => 'Produksi', 'item' => 'Studio', 'budget' => 5000000, 'actual' => 6500000, 'note' => 'Lembur studio'])
            ->assertRedirect(route('dashboard.budget.index'));
        $kanaya->post(route('dashboard.budget.store'), ['project_id' => $project->id, 'category' => 'Promosi', 'item' => 'Iklan', 'budget' => 2000000])->assertRedirect();

        $studio = ProjectBudget::where('item', 'Studio')->firstOrFail();
        $this->assertEquals(0, ProjectBudget::where('item', 'Iklan')->value('actual'), 'Realisasi kosong dianggap 0.');
        $this->assertSame($this->p['manajer']->id, $studio->updated_by);

        $totals = $project->fresh()->budgetTotals();
        $this->assertEquals(7000000, $totals['budget']);
        $this->assertEquals(6500000, $totals['actual']);
        $this->assertEquals(500000, $totals['remaining']);

        $kanaya->patch(route('dashboard.budget.update', $studio), ['project_id' => $project->id, 'category' => 'Produksi', 'item' => 'Studio', 'budget' => 5000000, 'actual' => 6500000])->assertRedirect();
        $this->assertEquals(-1500000, $studio->fresh()->budget - $studio->fresh()->actual, 'Realisasi melebihi budget → selisih minus.');

        $kanaya->get(route('dashboard.budget.edit', $studio))->assertOk();
        $kanaya->delete(route('dashboard.budget.destroy', $studio))->assertRedirect();
        $this->assertDatabaseCount('project_budgets', 1);
    }

    public function test_budget_validation_and_access(): void
    {
        $project = Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        $kanaya = $this->actingAs($this->p['manajer']);
        $ok = ['project_id' => $project->id, 'category' => 'Produksi', 'item' => 'Studio', 'budget' => 1];

        $kanaya->post(route('dashboard.budget.store'), array_merge($ok, ['project_id' => 9999]))->assertSessionHasErrors('project_id');
        $kanaya->post(route('dashboard.budget.store'), array_merge($ok, ['budget' => -5]))->assertSessionHasErrors('budget');
        $kanaya->post(route('dashboard.budget.store'), array_merge($ok, ['item' => '']))->assertSessionHasErrors('item');
        $kanaya->post(route('dashboard.budget.store'), array_merge($ok, ['actual' => -1]))->assertSessionHasErrors('actual');
        $this->assertDatabaseCount('project_budgets', 0);

        $this->actingAs($this->p['hrd'])->get(route('dashboard.budget.index'))->assertForbidden();
        $this->actingAs($this->p['gepeng'])->post(route('dashboard.budget.store'), $ok)->assertForbidden();
    }
}
