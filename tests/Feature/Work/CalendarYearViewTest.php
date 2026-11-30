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
 * Tampilan kalender tahunan: durasi project sebagai hari tersambung (tanpa Gantt), filter,
 * parameter buruk tidak merusak halaman, dan section terbatas tidak ikut dihitung.
 */
class CalendarYearViewTest extends TestCase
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

    public function test_year_view_marks_project_duration_as_connected_days_without_gantt(): void
    {
        $this->a->update(['start_date' => '2026-06-01', 'end_date' => '2026-06-10']);
        $this->project('Kosong'); // tanpa tanggal: tidak ada jalur
        $this->project('Lama', ['start_date' => '2024-01-01', 'end_date' => '2024-02-01']);

        $res = $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar', ['view' => 'year', 'year' => 2026]))
            ->assertOk();

        $res->assertSee('Project Timeline · Tahunan', false)
            ->assertSee('data-span="' . $this->a->id . '"', false);
        $this->assertSame(10, substr_count($res->getContent(), 'data-span="' . $this->a->id . '"')); // 1–10 Jun
        $this->assertStringNotContainsString('data-span="' . Project::where('name', 'Lama')->value('id') . '"', $res->getContent());
        $res->assertDontSee('data-year-row', false)->assertDontSee('Timeline Project 2026', false);
    }

    public function test_year_view_filters_and_bad_params_do_not_break(): void
    {
        $this->a->update(['start_date' => '2026-06-01', 'end_date' => '2026-06-05']);
        $this->b->update(['start_date' => '2026-02-01', 'end_date' => '2026-02-03']);
        $g = $this->actingAs($this->p['gepeng']);

        $g->get(route('dashboard.work.calendar', ['view' => 'year', 'year' => 2026, 'project' => $this->a->id]))
            ->assertOk()->assertSee('data-span="' . $this->a->id . '"', false)
            ->assertDontSee('data-span="' . $this->b->id . '"', false);

        $g->get(route('dashboard.work.calendar', ['view' => 'year', 'year' => 'abc']))->assertOk();
        $g->get(route('dashboard.work.calendar', ['view' => 'year', 'year' => 1800]))->assertOk();
    }

    public function test_year_view_hides_items_of_restricted_sections_from_progress_and_ticks(): void
    {
        $this->item($this->a, 'RAHASIA', 'Judul rahasia', ['due_date' => '2026-07-01']);
        $this->section($this->a, 'RAHASIA')->viewers()->sync([$this->p['hrd']->id]);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.calendar', ['view' => 'year', 'year' => 2026]))
            ->assertOk()->assertDontSee('Judul rahasia');
    }
}
