<?php

namespace Tests\Feature\Work;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectSection;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Sel kalender (tiga chip + popup harian berisi semua item) dan pindah tanggal dengan drag &
 * drop (khusus pengelola, tercatat di Audit Log).
 */
class CalendarDragAndPopupTest extends TestCase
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

    public function test_cell_shows_three_chips_and_popup_data_has_every_item(): void
    {
        foreach (range(1, 5) as $n) {
            $this->item(['title' => "Padat $n", 'due_date' => '2026-09-24', 'item_no' => $n]);
        }

        $html = $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/\+2\s+item/', $html); // toleran terhadap pemformat Blade yang memecah baris
        $this->assertStringContainsString('wsmCalendar(', $html);
        $this->assertStringContainsString('Padat 5', $html); // ada di data popup harian
        $this->assertSame(3, substr_count($html, 'data-item-id="'));
    }

    public function test_manage_can_move_item_date_with_drag_endpoint_and_it_is_audited(): void
    {
        $item = $this->item(['due_date' => '2026-09-24']);

        $this->actingAs($this->p['aldora'])
            ->patchJson(route('dashboard.work.calendar.items.move', $item), ['due_date' => '2026-09-30'])
            ->assertOk()->assertJson(['ok' => true, 'due_date' => '2026-09-30']);

        $this->assertSame('2026-09-30', $item->fresh()->due_date->toDateString());
        $this->assertTrue(AuditLog::query()->where('action', 'Deadline task dipindah')->exists());
    }

    public function test_drag_endpoint_rejects_view_only_and_bad_dates(): void
    {
        $item = $this->item(['due_date' => '2026-09-24']);

        $this->actingAs($this->p['gepeng'])
            ->patchJson(route('dashboard.work.calendar.items.move', $item), ['due_date' => '2026-09-30'])->assertForbidden();

        $this->actingAs($this->p['aldora'])
            ->patchJson(route('dashboard.work.calendar.items.move', $item), ['due_date' => 'besok'])->assertStatus(422);

        $this->assertSame('2026-09-24', $item->fresh()->due_date->toDateString());
    }

    public function test_view_only_user_gets_no_draggable_setup_but_still_gets_popup(): void
    {
        $this->item(['due_date' => '2026-09-24']);
        $html = $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar'))->assertOk()->getContent();

        $this->assertStringContainsString("wsmCalendar(", $html);
        $this->assertMatchesRegularExpression('/wsmCalendar\(.*?,\s*false,/s', $html); // canManage = false -> drag tidak diaktifkan
    }
}
