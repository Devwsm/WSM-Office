<?php

namespace Tests\Feature\Work;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Kalender Bersama karyawan (/app/kalender-tim):
 * - tanpa akses dashboard Work: hanya task yang berkaitan dengan dirinya;
 * - akses lihat/kelola (dan Owner): semua task yang boleh dilihatnya;
 * - task milik sendiri bisa diubah status & catatannya dari popup harian;
 * - filter status dengan tickbox (boleh lebih dari satu).
 */
class SharedCalendarOwnTasksTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private User $staff;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->staff = $this->makeUser('karyawan', [], $this->p['manajer']->id, ['name' => 'Khrisna Legal']);
        $this->project = Project::create([
            'slug' => Project::uniqueSlugFrom('Album Q4'),
            'name' => 'Album Q4',
            'priority' => 'High',
            'status' => 'On Development',
            'visibility' => 'all',
            'created_by' => $this->p['owner']->id,
        ]);
    }

    private function task(string $title, array $o = []): WorkItem
    {
        static $no = 0;

        return WorkItem::create(array_merge([
            'project_id' => $this->project->id,
            'section' => 'CONTRACT',
            'item_no' => ++$no,
            'title' => $title,
            'due_date' => '2026-09-24',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    /**
     * Cek teks di halaman tanpa terpengaruh pemformat Blade yang memotong teks ke baris baru
     * atau menggeser spasi di dalam tag (semua spasi/enter dianggap satu spasi).
     */
    private function seeSquashed(\Illuminate\Testing\TestResponse $response, string $text, bool $expected = true): void
    {
        $html = preg_replace('/\s+/u', ' ', $response->getContent());

        $expected
            ? $this->assertStringContainsString($text, $html)
            : $this->assertStringNotContainsString($text, $html);
    }

    private function calendar(User $user, string $query = '')
    {
        return $this->actingAs($user)->get(route('employee.workTracker.calendar') . '?month=2026-09' . $query);
    }

    // --- Isi kalender ---------------------------------------------------------------------

    public function test_user_without_work_access_sees_only_tasks_related_to_them(): void
    {
        $this->task('Task milik legal', ['pic_employee_id' => $this->staff->id]);
        $this->task('Task orang lain di project terbuka', ['pic_employee_id' => $this->p['aldora']->id]);
        $this->task('Task tanpa project', ['project_id' => null, 'section' => 'General']);
        $shared = $this->task('Task bareng', ['pic_employee_id' => $this->p['aldora']->id]);
        $shared->additionalPics()->attach($this->staff->id);
        // Nama yang hanya tertulis di catatan teks bukan PIC, jadi tidak dianggap berhubungan.
        $this->task('Task catatan nama', ['additional_pic' => 'Khrisna Legal']);

        $response = $this->calendar($this->staff)->assertOk();

        $this->seeSquashed($response, 'Task milik legal');
        $this->seeSquashed($response, 'Task bareng');
        $this->seeSquashed($response, 'Task orang lain di project terbuka', false);
        $this->seeSquashed($response, 'Task tanpa project', false);
        $this->seeSquashed($response, 'Task catatan nama', false);
        $this->assertCount(2, $response->viewData('dayPopups')['2026-09-24']['items']);
    }

    public function test_view_only_and_manage_access_still_see_everything_they_may_see(): void
    {
        $this->task('Task orang lain', ['pic_employee_id' => $this->p['hrd']->id]);

        foreach (['gepeng', 'aldora', 'owner'] as $who) {
            $this->calendar($this->p[$who])->assertOk()->assertSee('Task orang lain');
        }
    }

    public function test_project_dropdown_and_legend_only_list_projects_with_my_tasks(): void
    {
        $other = Project::create([
            'slug' => Project::uniqueSlugFrom('Proyek Orang Lain'),
            'name' => 'Proyek Orang Lain',
            'priority' => 'High',
            'status' => 'On Development',
            'visibility' => 'all',
            'created_by' => $this->p['owner']->id,
        ]);
        $this->task('Task legal', ['pic_employee_id' => $this->staff->id]);
        $this->task('Task proyek lain', ['project_id' => $other->id, 'pic_employee_id' => $this->p['aldora']->id]);

        $this->calendar($this->staff)->assertOk()
            ->assertSee('Album Q4')
            ->assertDontSee('Proyek Orang Lain');
    }

    public function test_pic_dropdown_does_not_list_other_people_for_a_user_without_access(): void
    {
        $this->task('Task legal', ['pic_employee_id' => $this->staff->id]);
        $this->task('Task aldora', ['pic_employee_id' => $this->p['aldora']->id]);

        $names = $this->calendar($this->staff)->assertOk()->viewData('picOptions')->pluck('name')->all();

        $this->assertSame(['Khrisna Legal'], $names);
    }

    public function test_forcing_another_persons_filter_shows_nothing_of_theirs(): void
    {
        $this->task('Task aldora', ['pic_employee_id' => $this->p['aldora']->id]);

        $this->calendar($this->staff, '&pic=' . $this->p['aldora']->id)->assertOk()->assertDontSee('Task aldora');
    }

    // --- Popup: ubah status & catatan task sendiri ----------------------------------------

    public function test_every_task_a_user_without_access_sees_can_be_updated_by_them(): void
    {
        $mine = $this->task('Task milik legal', ['pic_employee_id' => $this->staff->id, 'notes' => 'Catatan lama']);
        $shared = $this->task('Task bareng', ['pic_employee_id' => $this->p['aldora']->id]);
        $shared->additionalPics()->attach($this->staff->id);
        $this->task('Cuma nama di catatan', ['additional_pic' => 'Khrisna Legal']);

        $items = collect($this->calendar($this->staff)->assertOk()->viewData('dayPopups')['2026-09-24']['items'])
            ->keyBy('title');

        // Berhubungan = PIC: yang terlihat selalu bisa diubah status dan catatannya.
        $this->assertCount(2, $items);
        foreach ($items as $row) {
            $this->assertTrue($row['mine']);
        }
        $this->assertSame('Catatan lama', $items['Task milik legal']['notes']);
        $this->assertSame(route('employee.workItems.progress', $mine), $items['Task milik legal']['progress_url']);
        $this->assertSame(route('employee.workItems.note', $mine), $items['Task milik legal']['note_url']);
        $this->assertArrayNotHasKey('Cuma nama di catatan', $items->all());
    }

    public function test_view_only_access_sees_a_task_it_is_not_pic_of_without_update_addresses(): void
    {
        $this->task('Task aldora', ['pic_employee_id' => $this->p['aldora']->id, 'notes' => 'RAHASIA-ALDORA']);

        $row = $this->calendar($this->p['gepeng'])->assertOk()->viewData('dayPopups')['2026-09-24']['items'][0];

        $this->assertSame('Task aldora', $row['title']);
        $this->assertArrayNotHasKey('mine', $row);
        $this->assertArrayNotHasKey('note_url', $row);
        $this->assertArrayNotHasKey('notes', $row);
    }

    public function test_popup_never_hands_out_update_addresses_for_someone_elses_task(): void
    {
        $theirs = $this->task('Task aldora', ['pic_employee_id' => $this->p['aldora']->id, 'notes' => 'RAHASIA-ALDORA']);

        // Gepeng punya akses lihat dan melihat task itu, tetapi bukan PIC-nya.
        $response = $this->calendar($this->p['gepeng'])->assertOk();
        $this->seeSquashed($response, 'Task aldora');
        $this->seeSquashed($response, 'RAHASIA-ALDORA', false);
        $this->seeSquashed($response, route('employee.workItems.note', $theirs), false);
    }

    public function test_user_without_access_can_update_status_and_note_from_the_popup_and_returns_to_that_day(): void
    {
        $mine = $this->task('Task milik legal', ['pic_employee_id' => $this->staff->id]);
        $back = '/app/kalender-tim?month=2026-09#hari-2026-09-24';

        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.progress', $mine), ['progress' => 'Confirmed', 'return_to' => $back])
            ->assertRedirect($back);
        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.note', $mine), ['notes' => 'Sudah dicek legal', 'return_to' => $back])
            ->assertRedirect($back);

        $this->assertSame('Confirmed', $mine->fresh()->progress);
        $this->assertSame('Sudah dicek legal', $mine->fresh()->notes);
    }

    public function test_user_without_access_cannot_update_someone_elses_task_by_guessing_the_address(): void
    {
        $theirs = $this->task('Task aldora', ['pic_employee_id' => $this->p['aldora']->id]);

        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.progress', $theirs), ['progress' => 'Done'])->assertForbidden();
        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.note', $theirs), ['notes' => 'Diubah paksa'])->assertForbidden();

        $this->assertSame('Pending', $theirs->fresh()->progress);
        $this->assertNull($theirs->fresh()->notes);
    }

    public function test_page_ships_the_forms_and_reopens_the_popup_from_the_address_hash(): void
    {
        $this->task('Task milik legal', ['pic_employee_id' => $this->staff->id]);

        $response = $this->calendar($this->staff)->assertOk();
        $this->seeSquashed($response, 'Simpan Catatan');
        $this->seeSquashed($response, '#hari-');
        $this->seeSquashed($response, 'name="return_to"');
    }

    // --- Tombol pintas ke Work Control ----------------------------------------------------

    public function test_only_manage_access_gets_the_shortcut_to_timeline_calendar(): void
    {
        $link = route('dashboard.work.calendar', ['month' => '2026-09']);

        $this->calendar($this->p['aldora'])->assertOk()->assertSee($link, false);
        $this->calendar($this->p['owner'])->assertOk()->assertSee($link, false);
        $this->calendar($this->p['gepeng'])->assertOk()->assertDontSee($link, false);
        $this->calendar($this->staff)->assertOk()->assertDontSee($link, false);
    }

    // --- Filter status --------------------------------------------------------------------

    public function test_status_filter_keeps_only_selected_statuses_and_supports_several(): void
    {
        $this->task('Lagi pending', ['pic_employee_id' => $this->staff->id, 'progress' => 'Pending']);
        $this->task('Lagi follow up', ['pic_employee_id' => $this->staff->id, 'progress' => 'Follow Up']);
        $this->task('Sudah done', ['pic_employee_id' => $this->staff->id, 'progress' => 'Done']);

        $this->calendar($this->staff, '&status[]=Done')->assertOk()
            ->assertSee('Sudah done')->assertDontSee('Lagi pending')->assertDontSee('Lagi follow up');

        $this->calendar($this->staff, '&status[]=Pending&status[]=Follow+Up')->assertOk()
            ->assertSee('Lagi pending')->assertSee('Lagi follow up')->assertDontSee('Sudah done');

        // Tanpa filter / filter ngawur: semua tampil.
        $this->calendar($this->staff)->assertOk()->assertSee('Sudah done')->assertSee('Lagi pending');
        $this->calendar($this->staff, '&status[]=Ngawur')->assertOk()->assertSee('Sudah done')->assertSee('Lagi pending');
    }

    public function test_status_filter_is_offered_with_all_six_statuses_and_carried_to_month_links(): void
    {
        $this->task('Lagi pending', ['pic_employee_id' => $this->staff->id]);

        $response = $this->calendar($this->staff, '&status[]=Pending')->assertOk();

        foreach (['Pending', 'On Development', 'Follow Up', 'Confirmed', 'Done', 'Postpone'] as $status) {
            $response->assertSee('value="' . $status . '"', false);
        }
        $response->assertViewHas('statusFilter', ['Pending']);
        $response->assertSee('status%5B0%5D=Pending', false);
    }

    public function test_status_filter_combines_with_project_and_pic_filters(): void
    {
        $this->task('Cocok semua', ['pic_employee_id' => $this->staff->id, 'progress' => 'Done']);
        $this->task('Status beda', ['pic_employee_id' => $this->staff->id, 'progress' => 'Pending']);

        $this->calendar($this->staff, '&status[]=Done&pic=' . $this->staff->id . '&project=' . $this->project->id)
            ->assertOk()->assertSee('Cocok semua')->assertDontSee('Status beda');
    }
}