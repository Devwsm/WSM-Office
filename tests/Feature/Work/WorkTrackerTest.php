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
 * Work Tracker: pengelompokan task per project dan section, filter, serta catatan inline
 * (hanya pengelola).
 */
class WorkTrackerTest extends TestCase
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

    public function test_tracker_groups_tasks_per_project_and_section_and_filters(): void
    {
        $a = $this->project(['name' => 'Album Q3']);
        $b = $this->project(['name' => 'Merch Drop']);
        $this->item(['project_id' => $a->id, 'title' => 'Task A', 'section' => 'CONTRACT', 'progress' => 'Pending']);
        $this->item(['project_id' => $a->id, 'title' => 'Task A2', 'section' => 'SONG', 'progress' => 'Done', 'item_no' => 2]);
        $this->item(['project_id' => $b->id, 'title' => 'Task B', 'section' => 'CONTRACT', 'progress' => 'Pending']);
        $this->item(['project_id' => null, 'title' => 'Task Lepas', 'section' => '', 'progress' => 'Pending']);

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()
            ->assertSee('Task A2')
            ->assertViewHas('cards', function ($cards) use ($a) {
                $first = $cards->firstWhere(fn($c) => $c['project']?->id === $a->id);

                return $cards->count() === 3 // 2 project + kartu "Tanpa Project"
                    && $first['total'] === 2 && $first['done'] === 1 && $first['pct'] === 50
                    && $first['sections']->pluck('name')->all() === ['CONTRACT', 'SONG'];
            })
            ->assertViewHas('stats', fn($s) => $s['done'] === 1);

        $this->get(route('dashboard.work.tracker.index', ['project_id' => $b->id]))
            ->assertViewHas('cards', fn($c) => $c->count() === 1 && $c[0]['sections'][0]['rows']->pluck('title')->all() === ['Task B'])
            ->assertViewHas('selectedProjectId', $b->id);

        // Section yang sudah ada dikirim ke form task, per project, tidak ikut terfilter.
        $this->get(route('dashboard.work.tracker.index', ['project_id' => $a->id, 'progress' => 'Done']))
            ->assertViewHas('sectionsByProject', fn($m) => $m[$a->id] === ['CONTRACT', 'SONG'] && $m[$b->id] === ['CONTRACT'] && $m[0] === []);

        // Filter progress: progres project tetap dihitung dari SEMUA item.
        $this->get(route('dashboard.work.tracker.index', ['project_id' => $a->id, 'progress' => 'Done']))
            ->assertViewHas('cards', fn($c) => $c[0]['shown'] === 1 && $c[0]['pct'] === 50);
    }

    public function test_inline_note_can_be_saved_by_manager_only(): void
    {
        $item = $this->item();

        $this->actingAs($this->p['gepeng'])->patch(route('dashboard.work.tracker.items.note', $item), ['notes' => 'x'])->assertForbidden();

        $this->actingAs($this->p['aldora'])
            ->patch(route('dashboard.work.tracker.items.note', $item), ['notes' => 'Sudah kirim revisi'], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Sudah kirim revisi', $item->fresh()->notes);
    }
}
