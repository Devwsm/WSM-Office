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
 * Edit item dari modal kalender: detail hanya untuk pengelola, update, validasi, dan
 * patuh pada section terbatas.
 */
class CalendarItemEditModalTest extends TestCase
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

    public function test_calendar_exposes_item_details_and_modal_for_managers_only(): void
    {
        $this->item($this->a, 'SONG', 'Final mixdown', ['due_date' => '2026-09-24', 'notes' => 'cek stem']);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.calendar'))
            ->assertOk()->assertSee('Final mixdown')->assertSee('Edit Item')->assertSee('update_url', false);

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar'))
            ->assertOk()->assertSee('Detail Item')->assertDontSee('Save Item');
    }

    public function test_item_can_be_updated_from_calendar_modal(): void
    {
        $item = $this->item($this->a, 'SONG', 'Lama', ['due_date' => '2026-09-24', 'additional_pic' => 'ALL TEAM']);

        $this->actingAs($this->p['aldora'])->patchJson(route('dashboard.work.calendar.items.update', $item), [
            'title' => "Baru\nbaris dua",
            'due_date' => '2026-09-30',
            'pic_employee_id' => $this->p['aldora']->id,
            'additional_pic_ids' => [$this->p['gepeng']->id],
            'progress' => 'On Development',
            'priority' => 'High',
            'link' => 'https://example.com/x',
            'notes' => 'update terakhir',
        ])->assertOk()->assertJson(['ok' => true]);

        $item->refresh();
        $this->assertSame('Baru baris dua', $item->title);
        $this->assertSame('2026-09-30', $item->due_date->toDateString());
        $this->assertSame('On Development', $item->progress);
        $this->assertSame('High', $item->priority);
        $this->assertSame($this->p['aldora']->id, $item->pic_employee_id);
        $this->assertSame([$this->p['gepeng']->id], $item->additionalPics()->pluck('users.id')->all());
        $this->assertNull($item->additional_pic); // catatan teks lama "ALL TEAM" digantikan PIC nyata
        $this->assertTrue(AuditLog::where('action', 'Task diperbarui (kalender)')->exists());
    }

    public function test_calendar_update_validates_and_is_denied_for_view_only(): void
    {
        $item = $this->item($this->a, 'SONG', 'Lama');
        $url = route('dashboard.work.calendar.items.update', $item);
        $ok = ['title' => 'T', 'progress' => 'Pending', 'priority' => 'Low'];
        $as = $this->actingAs($this->p['aldora']);

        $as->patchJson($url, ['title' => '  ', 'progress' => 'Pending', 'priority' => 'Low'])->assertStatus(422);
        $as->patchJson($url, ['progress' => 'Ngawur'] + $ok)->assertStatus(422);
        $as->patchJson($url, ['link' => 'bukan-url'] + $ok)->assertStatus(422);
        // PIC 2 tanpa PIC 1, dan PIC 2 sama dengan PIC 1.
        $as->patchJson($url, ['additional_pic_ids' => [$this->p['gepeng']->id]] + $ok)->assertStatus(422);
        $as->patchJson($url, ['pic_employee_id' => $this->p['gepeng']->id, 'additional_pic_ids' => [$this->p['gepeng']->id]] + $ok)->assertStatus(422);
        $this->assertSame('Lama', $item->fresh()->title);

        $this->actingAs($this->p['gepeng'])->patchJson($url, $ok)->assertForbidden();
    }

    public function test_calendar_update_respects_restricted_sections(): void
    {
        $item = $this->item($this->a, 'RAHASIA', 'Rahasia');
        $this->section($this->a, 'RAHASIA')->viewers()->sync([$this->p['hrd']->id]);

        $this->actingAs($this->p['aldora'])->patchJson(route('dashboard.work.calendar.items.update', $item), [
            'title' => 'Dibobol',
            'progress' => 'Pending',
            'priority' => 'Low',
        ])->assertForbidden();
        $this->assertSame('Rahasia', $item->fresh()->title);
    }
}
