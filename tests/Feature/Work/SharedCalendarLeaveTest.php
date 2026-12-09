<?php

namespace Tests\Feature\Work;

use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Cuti tim di Kalender Bersama (/app/kalender-tim): penanda di grid dan popup info beserta
 * alasannya, untuk semua karyawan. Hari uji dibekukan Senin 2026-09-21.
 */
class SharedCalendarLeaveTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        // Karyawan tanpa akses dashboard apa pun.
        $this->staff = $this->makeUser('karyawan', [], $this->p['manajer']->id, ['name' => 'Legal Staff']);
    }

    private function leave(User $user, string $from, string $to, array $o = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'user_id' => $user->id,
            'type' => 'cuti_tahunan',
            'start_date' => $from,
            'end_date' => $to,
            'work_days' => 1,
            'reason' => 'Liburan keluarga',
            'status' => 'disetujui',
        ], $o));
    }

    private function calendar(User $user, string $query = '')
    {
        return $this->actingAs($user)->get(route('employee.workTracker.calendar') . '?month=2026-09' . $query);
    }

    /** @return list<array<string, mixed>> */
    private function leavesOn(User $user, string $date, string $query = ''): array
    {
        return $this->calendar($user, $query)->assertOk()->viewData('dayPopups')[$date]['leaves'];
    }

    /** Cek teks halaman tanpa terpengaruh pemformat Blade (semua spasi/enter dianggap satu spasi). */
    private function seeSquashed($response, string $text, bool $expected = true): void
    {
        $html = preg_replace('/\s+/u', ' ', $response->getContent());

        $expected
            ? $this->assertStringContainsString($text, $html)
            : $this->assertStringNotContainsString($text, $html);
    }

    public function test_every_employee_sees_leave_with_its_reason_in_the_day_popup(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-25');

        foreach ([$this->p['owner'], $this->p['aldora'], $this->p['gepeng'], $this->p['hrd'], $this->staff] as $viewer) {
            $leave = $this->leavesOn($viewer, '2026-09-24')[0];

            $this->assertSame($this->p['gepeng']->name, $leave['name']);
            $this->assertSame('Cuti Tahunan', $leave['type']);
            $this->assertSame('24 Sep – 25 Sep', $leave['range']);
            $this->assertSame('Liburan keluarga', $leave['reason']);
            $this->assertSame($viewer->is($this->p['gepeng']), $leave['mine']);
        }
    }

    public function test_leave_without_access_to_work_is_still_visible_and_tasks_stay_restricted(): void
    {
        $project = Project::create(['name' => 'Album Q4', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        WorkItem::create([
            'project_id' => $project->id,
            'section' => 'General',
            'item_no' => 1,
            'title' => 'Task orang lain',
            'due_date' => '2026-09-24',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'pic_employee_id' => $this->p['aldora']->id,
            'created_by' => $this->p['owner']->id,
        ]);
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');

        $response = $this->calendar($this->staff)->assertOk();

        $this->seeSquashed($response, 'Task orang lain', false);   // aturan task tidak berubah
        $this->assertCount(1, $response->viewData('dayPopups')['2026-09-24']['leaves']);
    }

    public function test_multi_day_leave_marks_every_date_and_crosses_month_edges_of_the_grid(): void
    {
        // Grid September 2026 mulai Minggu 30 Agustus: cuti 28-31 Agustus ikut tampil di tanggal grid-nya.
        $this->leave($this->p['gepeng'], '2026-08-28', '2026-09-02');

        $days = $this->calendar($this->p['aldora'])->assertOk()->viewData('dayPopups');

        foreach (['2026-08-30', '2026-08-31', '2026-09-01', '2026-09-02'] as $date) {
            $this->assertCount(1, $days[$date]['leaves'], $date);
        }
        $this->assertSame([], $days['2026-09-03']['leaves']);
    }

    public function test_only_approved_annual_and_personal_leave_reaches_the_calendar(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-22', '2026-09-22', ['type' => 'izin_pribadi']);
        $this->leave($this->p['gepeng'], '2026-09-23', '2026-09-23', ['type' => 'izin_sakit', 'reason' => 'DEMAM-RAHASIA']);
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24', ['type' => 'lainnya']);
        $this->leave($this->p['gepeng'], '2026-09-25', '2026-09-25', ['status' => 'pending']);
        $this->leave($this->p['gepeng'], '2026-09-26', '2026-09-26', ['status' => 'ditolak']);

        $response = $this->calendar($this->p['aldora'])->assertOk();
        $days = $response->viewData('dayPopups');

        $this->assertCount(1, $days['2026-09-22']['leaves']);
        foreach (['2026-09-23', '2026-09-24', '2026-09-25', '2026-09-26'] as $date) {
            $this->assertSame([], $days[$date]['leaves'], $date);
        }
        $this->seeSquashed($response, 'DEMAM-RAHASIA', false);
    }

    public function test_pic_filter_narrows_leave_to_that_person_but_project_and_status_filters_do_not_hide_it(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');
        $this->leave($this->p['hrd'], '2026-09-24', '2026-09-24');

        $picked = $this->leavesOn($this->p['aldora'], '2026-09-24', '&pic=' . $this->p['hrd']->id);
        $this->assertSame([$this->p['hrd']->name], array_column($picked, 'name'));

        $this->assertCount(2, $this->leavesOn($this->p['aldora'], '2026-09-24', '&status[]=Done'));
        $this->assertCount(2, $this->leavesOn($this->p['aldora'], '2026-09-24', '&project=999'));
    }

    public function test_grid_shows_a_leave_marker_and_the_popup_has_the_reason_block(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');
        $this->leave($this->p['hrd'], '2026-09-25', '2026-09-25');
        $this->leave($this->p['aldora'], '2026-09-25', '2026-09-25');

        $response = $this->calendar($this->p['owner'])->assertOk();

        // Satu orang: nama depan; lebih dari satu: jumlahnya.
        $this->seeSquashed($response, '🌴 ' . explode(' ', $this->p['gepeng']->name)[0]);
        $this->seeSquashed($response, '🌴 2 cuti');
        $this->seeSquashed($response, 'Alasan');
        $this->seeSquashed($response, 'popup.leaves');
    }

    public function test_leave_without_a_reason_is_sent_as_null_not_as_an_empty_string(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24', ['reason' => '   ']);

        $this->assertNull($this->leavesOn($this->p['aldora'], '2026-09-24')[0]['reason']);
    }

    public function test_leave_data_does_not_leak_ids_or_internal_fields(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');

        $leave = $this->leavesOn($this->p['aldora'], '2026-09-24')[0];

        $this->assertSame(
            ['mine', 'name', 'range', 'reason', 'type', 'type_bg', 'type_fg', 'type_line'],
            collect($leave)->keys()->sort()->values()->all(),
        );
    }

    public function test_each_leave_type_gets_its_own_badge_colors_in_the_popup_and_grid(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-22', '2026-09-22', ['type' => 'cuti_tahunan']);
        $this->leave($this->p['hrd'], '2026-09-22', '2026-09-22', ['type' => 'izin_pribadi']);
        $this->leave($this->p['aldora'], '2026-09-23', '2026-09-23', ['type' => 'izin_pribadi']);

        $response = $this->calendar($this->p['owner'])->assertOk();
        $days = $response->viewData('dayPopups');
        $byName = collect($days['2026-09-22']['leaves'])->keyBy('name');

        $annual = $byName[$this->p['gepeng']->name];
        $personal = $byName[$this->p['hrd']->name];
        $this->assertSame('Cuti Tahunan', $annual['type']);
        $this->assertSame('Izin Pribadi', $personal['type']);
        $this->assertNotSame($annual['type_fg'], $personal['type_fg']);
        $this->assertNotSame($annual['type_bg'], $personal['type_bg']);

        // Grid: satu jenis = warna jenisnya; campuran = kuning netral.
        $this->seeSquashed($response, 'background:' . $personal['type_bg'] . ';border-color:' . $personal['type_line']);
        $this->seeSquashed($response, 'background:#fff5cc;border-color:#d9b43f');
        $this->seeSquashed($response, ':style="\'background:\' + lv.type_fg"');
    }

    public function test_days_without_leave_keep_an_empty_list_so_the_popup_does_not_break(): void
    {
        $days = $this->calendar($this->p['aldora'])->assertOk()->viewData('dayPopups');

        $this->assertTrue(collect($days)->every(fn($day) => $day['leaves'] === []));
    }

    public function test_home_link_format_is_understood_by_the_calendar_page(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');

        // Tautan dari Home: ?month=YYYY-MM#hari-TANGGAL (popup dibuka oleh skrip halaman dari #hari-...).
        $this->actingAs($this->p['aldora'])
            ->get(route('employee.workTracker.calendar', ['month' => '2026-09']))
            ->assertOk()
            ->assertViewHas('dayPopups', fn($d) => isset($d['2026-09-24']) && count($d['2026-09-24']['leaves']) === 1);
    }
}