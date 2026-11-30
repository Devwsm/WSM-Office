<?php

namespace Tests\Feature\Work;

use App\Models\Project;
use App\Models\ProjectSection;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Filter Work Tracker berbasis checklist: banyak nilai sekaligus, nilai tunggal, dan nilai sampah diabaikan.
 */
class WorkTrackerFilterTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private Project $a;

    private Project $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->a = $this->project('Alpha');
        $this->b = $this->project('Beta');
    }

    private function project(string $name, array $o = []): Project
    {
        return Project::create(array_merge([
            'name' => $name,
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function item(Project $project, string $section, string $title, array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'project_id' => $project->id,
            'section' => $section,
            'item_no' => 1,
            'title' => $title,
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function section(Project $project, string $name): ProjectSection
    {
        return ProjectSection::where('project_id', $project->id)->where('name', $name)->firstOrFail();
    }

    public function test_filters_accept_several_values_and_still_accept_a_single_one(): void
    {
        $this->item($this->a, 'S', 'Tugas Alpha', ['progress' => 'Done']);
        $this->item($this->b, 'S', 'Tugas Beta');
        $c = $this->project('Gamma');
        $this->item($c, 'S', 'Tugas Gamma');
        $as = $this->actingAs($this->p['aldora']);

        $as->get(route('dashboard.work.tracker.index', ['project_id' => [$this->a->id, $this->b->id]]))
            ->assertOk()->assertSee('Tugas Alpha')->assertSee('Tugas Beta')->assertDontSee('Tugas Gamma');

        // Link lama dengan nilai tunggal tetap jalan.
        $as->get(route('dashboard.work.tracker.index', ['project_id' => $this->a->id]))
            ->assertOk()->assertSee('Tugas Alpha')->assertDontSee('Tugas Beta');

        $as->get(route('dashboard.work.tracker.index', ['progress' => ['Done', 'Pending']]))
            ->assertOk()->assertSee('Tugas Alpha')->assertSee('Tugas Beta');
        $as->get(route('dashboard.work.tracker.index', ['progress' => ['Done']]))
            ->assertOk()->assertSee('Tugas Alpha')->assertDontSee('Tugas Beta');
    }

    public function test_pic_filter_with_several_people_and_garbage_values_are_ignored(): void
    {
        $this->item($this->a, 'S', 'Milik Aldora', ['pic_employee_id' => $this->p['aldora']->id]);
        $this->item($this->a, 'S', 'Milik Gepeng', ['item_no' => 2, 'pic_employee_id' => $this->p['gepeng']->id]);
        $this->item($this->a, 'S', 'Milik HRD', ['item_no' => 3, 'pic_employee_id' => $this->p['hrd']->id]);
        $as = $this->actingAs($this->p['aldora']);

        $as->get(route('dashboard.work.tracker.index', ['pic' => [$this->p['aldora']->id, $this->p['gepeng']->id]]))
            ->assertOk()->assertSee('Milik Aldora')->assertSee('Milik Gepeng')->assertDontSee('Milik HRD');

        // Nilai ngawur dibuang -> sama dengan tanpa filter (tidak error).
        $as->get(route('dashboard.work.tracker.index', ['pic' => ['abc', '-1', ''], 'progress' => ['Ngawur'], 'focus' => 'xx']))
            ->assertOk()->assertSee('Milik HRD');
    }
}
