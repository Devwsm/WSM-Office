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
 * Filter Focus dan kolom pencarian di Work Tracker (semua dropdown berupa dropdown pencarian).
 */
class WorkTrackerFocusAndSearchTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->project = Project::create(['name' => 'Album Q4', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
    }

    private function item(array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'project_id' => $this->project->id,
            'section' => 'CONTRACT',
            'item_no' => 1,
            'title' => 'Item uji',
            'due_date' => '2026-09-24',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function section(string $name = 'CONTRACT'): ProjectSection
    {
        ProjectSection::ensure($this->project->id, $name);

        return ProjectSection::query()->where('project_id', $this->project->id)->where('name', $name)->firstOrFail();
    }

    public function test_tracker_filters_by_focus(): void
    {
        $this->item(['title' => 'Mepet hari ini', 'due_date' => '2026-09-21', 'item_no' => 1]); // WORKDAY = 2026-09-21
        $this->item(['title' => 'Sudah lewat', 'due_date' => '2026-09-01', 'item_no' => 2]);

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index', ['focus' => 'KELEWAT']))
            ->assertOk()
            ->assertSee('Sudah lewat')
            ->assertDontSee('Mepet hari ini');

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index', ['focus' => 'NGAWUR']))
            ->assertOk()->assertSee('Sudah lewat')->assertSee('Mepet hari ini'); // nilai tak dikenal diabaikan
    }

    public function test_tracker_marks_project_and_pic_dropdowns_as_searchable(): void
    {
        $this->item(['title' => 'Item pemicu section']);

        $html = $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))->assertOk()->getContent();

        // Filter Project & PIC, form Tambah Task (Project, PIC 1-3), dan PIC per baris memakai dropdown pencarian.
        $this->assertStringContainsString('wtSsPanel', $html);
        $this->assertStringContainsString('data-search-placeholder="Cari project…"', $html);
        $this->assertStringContainsString('data-search-placeholder="Cari pic…"', $html);
        $this->assertStringContainsString('data-search-placeholder="Cari nama PIC…"', $html);
        $this->assertGreaterThanOrEqual(7, substr_count($html, 'data-searchable'));

        // SEMUA dropdown Work Tracker = dropdown pencarian; keempat filter berupa checklist (multiple).
        foreach (['project_id', 'pic', 'progress', 'focus'] as $filter) {
            $this->assertMatchesRegularExpression('/<select name="' . $filter . '\[\]" multiple[^>]*data-searchable/', $html);
        }
        foreach (['progress', 'focus', 'section', 'priority'] as $word) {
            $this->assertStringContainsString('data-search-placeholder="Cari ' . $word . '…"', $html);
        }
    }
}
