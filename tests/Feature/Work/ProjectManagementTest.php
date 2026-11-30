<?php

namespace Tests\Feature\Work;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman Projects: daftar dengan progres, modal tambah, CRUD project, task terlepas saat
 * project dihapus, warna otomatis, dan slug unik.
 */
class ProjectManagementTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        Storage::fake('local');
        $this->p = $this->company();
    }

    private function project(array $o = []): Project
    {
        return Project::create(array_merge([
            'name' => 'Album Q3',
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function item(array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'section' => 'General',
            'item_no' => 1,
            'title' => 'Approval lirik',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    public function test_projects_page_lists_projects_with_progress_and_add_modal(): void
    {
        $a = $this->project(['name' => 'Album Q3']);
        $this->item(['project_id' => $a->id, 'progress' => 'Done']);
        $this->item(['project_id' => $a->id, 'title' => 'Lain', 'item_no' => 2, 'progress' => 'Pending']);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.projects.index'))
            ->assertOk()
            ->assertSee('Album Q3')
            ->assertSee('wtProjectForm', false)
            ->assertSee('wt-project-modal', false)
            ->assertViewHas('projects', fn($p) => $p[0]->items_total === 2 && $p[0]->items_done === 1);

        // View-only: bisa lihat daftar, tanpa tombol/modal tambah.
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.projects.index'))
            ->assertOk()->assertSee('Album Q3')->assertDontSee('wtProjectForm', false)->assertDontSee('wt-project-modal', false);
    }

    public function test_project_create_update_delete_and_delete_detaches_tasks(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);

        $aldora->post(route('dashboard.work.tracker.projects.store'), [
            'name' => 'Merch Drop Oktober',
            'color' => '#27c84d',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'priority' => 'High',
            'status' => 'Confirmed',
            'lead_employee_id' => $this->p['manajer']->id,
            'tracker_url' => 'https://example.com/board',
            'progress_recap' => 'Baru mulai',
        ])->assertSessionHas('status', 'Project ditambahkan.');

        $project = Project::where('name', 'Merch Drop Oktober')->firstOrFail();
        $this->assertSame('merch-drop-oktober', $project->slug);
        $this->assertSame('#27c84d', $project->color);
        $this->assertSame($this->p['aldora']->id, $project->created_by);

        $aldora->patch(route('dashboard.work.tracker.projects.update', $project), [
            'name' => 'Merch Drop Nov',
            'priority' => 'Low',
            'status' => 'Done',
        ])->assertSessionHas('status', 'Project diperbarui.');
        $this->assertSame('Merch Drop Nov', $project->fresh()->name);
        $this->assertSame('Done', $project->fresh()->status);

        $task = $this->item(['project_id' => $project->id]);
        $aldora->delete(route('dashboard.work.tracker.projects.destroy', $project))
            ->assertSessionHas('status', 'Project dihapus. Task yang nempel dipindah jadi "Tanpa Project".');

        $this->assertNull(Project::find($project->id));
        $this->assertNotNull($task->fresh(), 'Task tidak boleh ikut terhapus.');
        $this->assertNull($task->fresh()->project_id);
    }

    public function test_project_validation_and_automatic_color_and_unique_slug(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);
        $store = fn(array $o) => $aldora->post(route('dashboard.work.tracker.projects.store'), array_merge(
            ['name' => 'Proyek', 'priority' => 'Low', 'status' => 'Pending'],
            $o
        ));

        $store(['color' => 'merah'])->assertSessionHasErrors('color');
        $store(['color' => '#12345'])->assertSessionHasErrors('color');
        $store(['start_date' => '2026-10-10', 'end_date' => '2026-10-01'])->assertSessionHasErrors('end_date');
        $store(['name' => ''])->assertSessionHasErrors('name');
        $store(['priority' => 'Urgent'])->assertSessionHasErrors('priority');
        $store(['status' => 'Selesai banget'])->assertSessionHasErrors('status');
        $store(['tracker_url' => 'bukan-url'])->assertSessionHasErrors('tracker_url');
        $store(['lead_employee_id' => 9999])->assertSessionHasErrors('lead_employee_id');
        $this->assertDatabaseCount('projects', 0);

        $store(['color' => ''])->assertRedirect()->assertSessionHasNoErrors();
        $store(['color' => ''])->assertRedirect()->assertSessionHasNoErrors();

        $slugs = Project::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['proyek', 'proyek-2'], $slugs);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', Project::first()->color, 'Warna kosong harus diisi otomatis dari palet.');
    }
}
