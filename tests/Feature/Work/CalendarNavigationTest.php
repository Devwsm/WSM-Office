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
 * Timeline Calendar bersama: render, navigasi bulan, filter, dan kalender tim di App Mode untuk semua role.
 */
class CalendarNavigationTest extends TestCase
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

    public function test_timeline_calendar_renders_navigates_months_and_filters(): void
    {
        $project = $this->project();
        $this->item(['project_id' => $project->id, 'title' => 'Posting teaser', 'due_date' => '2026-09-24', 'pic_employee_id' => $this->p['gepeng']->id]);
        $this->item(['title' => 'Task bulan depan', 'due_date' => '2026-10-05', 'item_no' => 2]);

        $g = $this->actingAs($this->p['gepeng']);

        $g->get(route('dashboard.work.calendar'))->assertOk()->assertSee('Posting teaser');
        $g->get(route('dashboard.work.calendar', ['month' => '2026-10']))->assertOk()->assertSee('Task bulan depan');
        $g->get(route('dashboard.work.calendar', ['month' => 'ngawur']))->assertOk();
        $g->get(route('dashboard.work.calendar', ['project' => $project->id]))->assertOk()->assertSee('Posting teaser');
        $g->get(route('dashboard.work.calendar', ['pic' => $this->p['gepeng']->id]))->assertOk();
    }

    public function test_employee_shared_calendar_renders_for_every_role(): void
    {
        $this->item(['title' => 'Posting teaser', 'due_date' => '2026-09-24']);

        foreach ($this->p as $user) {
            $this->actingAs($user)->get(route('employee.workTracker.calendar'))->assertOk();
        }

        $this->actingAs($this->p['gepeng'])->get(route('employee.workTracker.calendar', ['month' => '2026-09']))
            ->assertOk()->assertSee('Posting teaser');
        $this->get(route('employee.workTracker.calendar', ['month' => 'ngawur']))->assertOk();
    }
}
