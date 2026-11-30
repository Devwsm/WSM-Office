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
 * Task di Work Tracker: CRUD, nomor item, wajib project + section, form hanya menawarkan
 * project/section yang ada, validasi, progres cepat, dan task muncul di My Work Tracker PIC.
 */
class WorkTaskTest extends TestCase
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

    public function test_view_only_user_cannot_change_projects_or_tasks(): void
    {
        $project = $this->project();
        $item = $this->item();
        $g = $this->actingAs($this->p['gepeng']);

        $g->post(route('dashboard.work.tracker.projects.store'), ['name' => 'X', 'priority' => 'Low', 'status' => 'Pending'])->assertForbidden();
        $g->patch(route('dashboard.work.tracker.projects.update', $project), ['name' => 'X', 'priority' => 'Low', 'status' => 'Pending'])->assertForbidden();
        $g->delete(route('dashboard.work.tracker.projects.destroy', $project))->assertForbidden();
        $g->post(route('dashboard.work.tracker.items.store'), ['title' => 'X', 'progress' => 'Pending', 'priority' => 'Low'])->assertForbidden();
        $g->patch(route('dashboard.work.tracker.items.update', $item), ['title' => 'X', 'progress' => 'Pending', 'priority' => 'Low'])->assertForbidden();
        $g->patch(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Done'])->assertForbidden();
        $g->delete(route('dashboard.work.tracker.items.destroy', $item))->assertForbidden();

        $this->assertSame('Approval lirik', $item->fresh()->title);
        $this->assertSame('Pending', $item->fresh()->progress);
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_task_create_update_delete_and_item_numbers_increase(): void
    {
        $project = $this->project();
        $aldora = $this->actingAs($this->p['aldora']);
        $payload = [
            'project_id' => $project->id,
            'section' => 'Pre-production',
            'title' => 'Approval lirik single',
            'due_date' => '2026-09-25',
            'pic_employee_id' => $this->p['gepeng']->id,
            'additional_pic' => 'Vendor',
            'progress' => 'On Development',
            'priority' => 'High',
            'notes' => 'Kirim H+1',
            'link' => 'https://example.com/lirik',
        ];

        $aldora->post(route('dashboard.work.tracker.items.store'), $payload)->assertSessionHas('status', 'Task ditambahkan.');
        $aldora->post(route('dashboard.work.tracker.items.store'), ['title' => 'Task kedua'] + $payload);

        $items = WorkItem::orderBy('id')->get();
        $this->assertEquals([1, 2], $items->pluck('item_no')->all());
        $this->assertSame($this->p['aldora']->id, $items[0]->created_by);
        $this->assertSame('2026-09-25', $items[0]->due_date->toDateString());
        $this->assertSame($this->p['gepeng']->id, $items[0]->pic_employee_id);

        $aldora->patch(route('dashboard.work.tracker.items.update', $items[0]), ['title' => 'Judul revisi', 'project_id' => $project->id, 'section' => 'Pre-production', 'progress' => 'Follow Up', 'priority' => 'Low'])
            ->assertSessionHas('status', 'Task diperbarui.');
        $this->assertSame('Judul revisi', $items[0]->fresh()->title);
        $this->assertSame('Follow Up', $items[0]->fresh()->progress);

        $aldora->delete(route('dashboard.work.tracker.items.destroy', $items[0]))->assertSessionHas('status', 'Task dihapus.');
        $this->assertDatabaseCount('work_items', 1);
    }

    public function test_task_must_have_an_existing_project_and_a_section(): void
    {
        // 3 lapis project > section > item. Form cuma menawarkan project & section
        // yang sudah ada (atau section baru), jadi task tanpa keduanya ditolak — bukan dibuat
        // diam-diam sebagai "Tanpa Project" hasil salah pencet.
        $aldora = $this->actingAs($this->p['aldora']);
        $project = $this->project();
        $base = ['title' => 'Tanpa induk', 'progress' => 'Pending', 'priority' => 'Medium'];

        $aldora->post(route('dashboard.work.tracker.items.store'), $base + ['section' => 'CONTRACT'])
            ->assertSessionHasErrors('project_id');
        $aldora->post(route('dashboard.work.tracker.items.store'), $base + ['project_id' => $project->id, 'section' => ''])
            ->assertSessionHasErrors('section');
        $this->assertDatabaseCount('work_items', 0);

        $aldora->post(route('dashboard.work.tracker.items.store'), $base + ['project_id' => $project->id, 'section' => 'CONTRACT'])
            ->assertSessionHas('status', 'Task ditambahkan.');
        $this->assertSame('CONTRACT', WorkItem::sole()->section);
    }

    public function test_tracker_without_projects_blocks_add_task_and_points_to_projects(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()
            ->assertSee('wtNeedProject()', false)
            ->assertDontSee('id="wtTaskForm"', false)
            ->assertSee(route('dashboard.work.projects.index'), false);
    }

    public function test_tracker_task_form_only_offers_existing_projects_and_sections(): void
    {
        $a = $this->project(['name' => 'Album Q3']);
        $this->item(['project_id' => $a->id, 'section' => 'CONTRACT']);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()
            ->assertSee('id="wtTaskForm"', false)
            ->assertDontSee('Tanpa Project</option>', false)
            ->assertSee('Pilih project…')
            ->assertViewHas('sectionsByProject', fn($m) => $m[$a->id] === ['CONTRACT']);
    }

    public function test_task_validation(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);
        $project = $this->project();
        $store = fn(array $o) => $aldora->post(route('dashboard.work.tracker.items.store'), array_merge(
            ['title' => 'T', 'project_id' => $project->id, 'section' => 'S', 'progress' => 'Pending', 'priority' => 'Low'],
            $o
        ));

        $store(['title' => ''])->assertSessionHasErrors('title');
        $store(['progress' => 'Selesai'])->assertSessionHasErrors('progress');
        $store(['priority' => 'Kritis'])->assertSessionHasErrors('priority');
        $store(['link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
        $store(['link' => 'bukan-url'])->assertSessionHasErrors('link');
        $store(['project_id' => null])->assertSessionHasErrors('project_id');
        $store(['project_id' => 9999])->assertSessionHasErrors('project_id');
        $store(['pic_employee_id' => 9999])->assertSessionHasErrors('pic_employee_id');
        $store(['due_date' => 'besok'])->assertSessionHasErrors('due_date');

        $this->assertDatabaseCount('work_items', 0);
    }

    public function test_quick_progress_change_supports_all_six_statuses_and_json(): void
    {
        $item = $this->item();
        $aldora = $this->actingAs($this->p['aldora']);

        foreach (WorkItem::PROGRESS_OPTIONS as $status) {
            $aldora->patch(route('dashboard.work.tracker.items.progress', $item), ['progress' => $status])->assertRedirect();
            $this->assertSame($status, $item->fresh()->progress);
        }

        $aldora->patch(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Postpone'], ['Accept' => 'application/json'])
            ->assertOk()->assertExactJson(['ok' => true]);

        $aldora->patch(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Ngawur'])->assertSessionHasErrors('progress');
        $this->assertSame('Postpone', $item->fresh()->progress);
    }

    public function test_tasks_show_up_in_my_work_tracker_of_the_assigned_employee_only(): void
    {
        $this->item(['title' => 'Milik Gepeng', 'pic_employee_id' => $this->p['gepeng']->id, 'progress' => 'On Development']);
        $this->item(['title' => 'Sudah selesai', 'pic_employee_id' => $this->p['gepeng']->id, 'progress' => 'Done', 'item_no' => 2]);
        $this->item(['title' => 'Milik Aldora', 'pic_employee_id' => $this->p['aldora']->id, 'item_no' => 3]);

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertOk()
            ->assertViewHas('openWorkItems', fn($i) => $i->pluck('title')->all() === ['Milik Gepeng'])
            ->assertViewHas('doneWorkItemsCount', 1);

        // Ubah progress lewat dashboard → langsung tercermin di Home.
        $item = WorkItem::where('title', 'Milik Gepeng')->first();
        $this->actingAs($this->p['aldora'])->patch(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Done']);

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertViewHas('openWorkItems', fn($i) => $i->isEmpty())
            ->assertViewHas('doneWorkItemsCount', 2);
    }
}
