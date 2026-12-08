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
 * Popup agenda harian di Kalender Bersama karyawan (/app/kalender-tim): hanya info,
 * tanpa data kelola, dan tidak pernah memuat lebih dari yang boleh dilihat penonton.
 */
class SharedCalendarPopupTest extends TestCase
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
        $this->project = Project::create([
            'slug' => Project::uniqueSlugFrom('Album Q4'),
            'name' => 'Album Q4',
            'priority' => 'High',
            'status' => 'On Development',
            'visibility' => 'all',
            'created_by' => $this->p['owner']->id,
        ]);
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

    private function calendar(User $user, string $query = '')
    {
        return $this->actingAs($user)->get(route('employee.workTracker.calendar') . '?month=2026-09' . $query);
    }

    public function test_popup_carries_day_info_for_a_visible_item(): void
    {
        $this->item([
            'title' => 'Approval cover album',
            'pic_employee_id' => $this->p['gepeng']->id,
        ]);

        $this->calendar($this->p['aldora'])
            ->assertOk()
            ->assertSee('Agenda Harian')
            ->assertSee('Approval cover album')
            ->assertSee('Album Q4')
            ->assertSee($this->p['gepeng']->name)
            ->assertViewHas('dayPopups', fn($days) => isset($days['2026-09-24'])
                && count($days['2026-09-24']['items']) === 1
                && $days['2026-09-24']['items'][0]['title'] === 'Approval cover album');
    }

    public function test_popup_never_exposes_notes_links_ids_or_edit_urls(): void
    {
        $item = $this->item([
            'title' => 'Item publik',
            'notes' => 'CATATAN-INTERNAL-XYZ',
            'link' => 'https://rahasia.example/dokumen-xyz',
        ]);

        $response = $this->calendar($this->p['aldora'])->assertOk();

        $response->assertSee('Item publik')
            ->assertDontSee('CATATAN-INTERNAL-XYZ')
            ->assertDontSee('rahasia.example')
            ->assertDontSee('kalender/item/' . $item->id)
            ->assertDontSee('Edit Item');

        $day = $response->viewData('dayPopups')['2026-09-24']['items'][0];
        $this->assertSame(
            ['color', 'done', 'focus', 'pic', 'priority', 'progress', 'project', 'section', 'text', 'title'],
            collect(array_keys($day))->sort()->values()->all(),
        );
    }

    public function test_locked_section_items_are_missing_from_grid_and_popup_for_outsiders(): void
    {
        $this->grant($this->p['hrd'], 'work', 'view');
        ProjectSection::ensure($this->project->id, 'CONTRACT');
        ProjectSection::query()->where('project_id', $this->project->id)->where('name', 'CONTRACT')
            ->firstOrFail()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kontrak']);

        $this->calendar($this->p['aldora'])->assertOk()->assertDontSee('Rahasia kontrak')
            ->assertViewHas('dayPopups', fn($d) => $d['2026-09-24']['items'] === []);
        $this->calendar($this->p['hrd'])->assertOk()->assertSee('Rahasia kontrak');
        $this->calendar($this->p['owner'])->assertOk()->assertSee('Rahasia kontrak');
    }

    public function test_restricted_project_is_hidden_even_when_forced_through_the_filter(): void
    {
        $secret = Project::create([
            'slug' => Project::uniqueSlugFrom('Proyek Tertutup'),
            'name' => 'Proyek Tertutup',
            'priority' => 'High',
            'status' => 'On Development',
            'visibility' => 'assigned',
            'created_by' => $this->p['owner']->id,
        ]);
        $this->item(['project_id' => $secret->id, 'section' => 'General', 'title' => 'Task tertutup']);

        $this->calendar($this->p['aldora'])->assertOk()
            ->assertDontSee('Task tertutup')->assertDontSee('Proyek Tertutup');
        // Menebak ID project lewat ?project= tidak membuka apa pun.
        $this->calendar($this->p['aldora'], '&project=' . $secret->id)->assertOk()
            ->assertDontSee('Task tertutup')
            ->assertViewHas('dayPopups', fn($d) => collect($d)->every(fn($day) => $day['items'] === []));
        $this->calendar($this->p['owner'])->assertOk()->assertSee('Task tertutup');
    }

    public function test_task_stays_visible_to_its_own_pic_even_in_a_restricted_project(): void
    {
        $secret = Project::create([
            'slug' => Project::uniqueSlugFrom('Proyek Tertutup'),
            'name' => 'Proyek Tertutup',
            'priority' => 'High',
            'status' => 'On Development',
            'visibility' => 'assigned',
            'created_by' => $this->p['owner']->id,
        ]);
        $this->item(['project_id' => $secret->id, 'section' => 'General', 'title' => 'Task milik gepeng', 'pic_employee_id' => $this->p['gepeng']->id]);

        $this->calendar($this->p['gepeng'])->assertOk()->assertSee('Task milik gepeng');
        $this->calendar($this->p['aldora'])->assertOk()->assertDontSee('Task milik gepeng');
    }

    public function test_employee_without_work_control_cannot_change_items_through_calendar_endpoints(): void
    {
        $item = $this->item(['title' => 'Tidak boleh diubah']);
        $staff = $this->makeUser('karyawan', [], $this->p['manajer']->id, ['name' => 'Tanpa Work']);

        $this->actingAs($staff)
            ->patchJson(route('dashboard.work.calendar.items.update', $item), ['title' => 'Diubah'])
            ->assertForbidden();
        $this->actingAs($staff)
            ->patchJson(route('dashboard.work.calendar.items.move', $item), ['due_date' => '2026-09-30'])
            ->assertForbidden();

        $this->assertSame('Tidak boleh diubah', $item->fresh()->title);
        $this->assertSame('2026-09-24', $item->fresh()->due_date->toDateString());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('employee.workTracker.calendar'))->assertRedirect();
    }
}