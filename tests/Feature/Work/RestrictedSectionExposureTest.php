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
 * Item di section terbatas tidak bocor: kalender dashboard, Excel & Export Center, sinkron
 * Google Sheet, kotak pencarian universal, dan kalender tim karyawan.
 */
class RestrictedSectionExposureTest extends TestCase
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

    public function test_dashboard_timeline_calendar_hides_locked_section_items(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kalender', 'due_date' => '2026-09-24']);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.calendar', ['month' => '2026-09']))
            ->assertOk()->assertDontSee('Rahasia kalender');
        $this->actingAs($this->p['owner'])->get(route('dashboard.work.calendar', ['month' => '2026-09']))
            ->assertOk()->assertSee('Rahasia kalender');
    }

    public function test_project_excel_and_export_center_skip_locked_section_items(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia ekspor']);
        $this->item(['title' => 'Terbuka ekspor', 'section' => 'OPEN', 'item_no' => 1]);

        $titles = fn($rows) => collect($rows)->flatten()->filter(fn($v) => is_string($v))->implode('|');

        $forManager = $titles((new \App\Exports\ProjectTrackerSheet($this->project, $this->p['aldora']))->array());
        $this->assertStringContainsString('Terbuka ekspor', $forManager);
        $this->assertStringNotContainsString('Rahasia ekspor', $forManager);

        $forOwner = $titles((new \App\Exports\ProjectTrackerSheet($this->project, $this->p['owner']))->array());
        $this->assertStringContainsString('Rahasia ekspor', $forOwner);

        $this->assertSame(1, (new \App\Exports\WorkItemExport($this->project->id, $this->p['aldora']))->rows()->count());
        $this->assertSame(2, (new \App\Exports\WorkItemExport($this->project->id, $this->p['owner']))->rows()->count());
    }

    public function test_sheet_sync_cannot_touch_or_create_items_in_a_locked_section(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $locked = $this->item(['title' => 'Rahasia sinkron']);
        $plan = ['rows' => [
            ['action' => 'create', 'apply' => ['section' => 'CONTRACT', 'title' => 'Sisipan', 'item_no' => '9'], 'pics' => null],
            ['action' => 'update', 'id' => $locked->id, 'apply' => ['title' => 'Ditimpa'], 'pics' => null],
        ]];

        $result = (new \App\Support\ProjectSheet\SheetSync($this->project, $this->p['aldora']))->apply($plan, $this->p['aldora']);
        $this->assertSame(['created' => 0, 'updated' => 0, 'skipped' => 2], $result);
        $this->assertSame('Rahasia sinkron', $locked->fresh()->title);

        // Owner tidak dibatasi.
        $result = (new \App\Support\ProjectSheet\SheetSync($this->project, $this->p['owner']))->apply($plan, $this->p['owner']);
        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame('Ditimpa', $locked->fresh()->title);
    }

    public function test_universal_search_box_and_row_search_text_are_rendered_without_locked_items(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kontrak', 'notes' => 'catatan rahasia']);
        $this->item(['title' => 'Revisi lagu', 'section' => 'OPEN', 'item_no' => 1, 'notes' => 'cek mixing', 'pic_employee_id' => $this->p['gepeng']->id]);

        $html = $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="wtSearch"', $html);
        $this->assertStringContainsString('id="wtSearchEmpty"', $html);
        // Bahan cari memuat judul, catatan, section, project, dan nama PIC.
        $this->assertMatchesRegularExpression('/data-search="[^"]*revisi lagu[^"]*cek mixing[^"]*open[^"]*album q4[^"]*"/', $html);
        $this->assertStringContainsString(mb_strtolower($this->p['gepeng']->name), $html);
        // Item section terkunci tidak punya baris, jadi tidak mungkin ketemu lewat pencarian.
        $this->assertStringNotContainsString('catatan rahasia', $html);
        $this->assertStringNotContainsString('Rahasia kontrak', $html);
    }

    public function test_restricted_section_items_are_hidden_from_employee_shared_calendar(): void
    {
        // Kalender bersama menampilkan task lintas orang hanya untuk pemilik akses Work.
        $this->grant($this->p['hrd'], 'work', 'view');
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kalender', 'due_date' => '2026-09-24']);

        $this->actingAs($this->p['gepeng'])->get(route('employee.workTracker.calendar'))
            ->assertOk()->assertDontSee('Rahasia kalender');
        $this->actingAs($this->p['hrd'])->get(route('employee.workTracker.calendar'))
            ->assertOk()->assertSee('Rahasia kalender');
    }
}