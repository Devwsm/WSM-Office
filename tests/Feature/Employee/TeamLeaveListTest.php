<?php

namespace Tests\Feature\Employee;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Daftar "Jadwal Cuti" di Home App Mode: semua karyawan melihat cuti semua orang (termasuk miliknya)
 * yang sedang/akan berlangsung sampai akhir bulan ke-3; tiap baris menuju Kalender Bersama di
 * bulan cuti itu dan membuka popup harinya. Hari uji dibekukan Senin 2026-09-21.
 */
class TeamLeaveListTest extends TestCase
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

    private function leave(User $user, string $from, string $to, array $o = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'user_id' => $user->id,
            'type' => 'cuti_tahunan',
            'start_date' => $from,
            'end_date' => $to,
            'work_days' => 1,
            'reason' => 'Liburan',
            'status' => 'disetujui',
        ], $o));
    }

    private function home(User $viewer)
    {
        return $this->actingAs($viewer)->get(route('employee.home'))->assertOk();
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    private function rows(User $viewer)
    {
        return $this->home($viewer)->viewData('teamLeaves');
    }

    /** Cek teks halaman tanpa terpengaruh pemformat Blade (semua spasi/enter dianggap satu spasi). */
    private function seeSquashed($response, string $text, bool $expected = true): void
    {
        $html = preg_replace('/\s+/u', ' ', $response->getContent());

        $expected
            ? $this->assertStringContainsString($text, $html)
            : $this->assertStringNotContainsString($text, $html);
    }

    public function test_every_role_sees_everyones_leave_and_their_own_is_marked(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24');
        $this->leave($this->p['hrd'], '2026-09-25', '2026-09-25');

        foreach ($this->p as $viewer) {
            $rows = $this->rows($viewer);

            $this->assertEqualsCanonicalizing(
                [$this->p['gepeng']->name, $this->p['hrd']->name],
                $rows->pluck('name')->all(),
                "{$viewer->name} harus melihat cuti semua orang",
            );
            foreach ($rows as $row) {
                $this->assertSame($row['name'] === $viewer->name, $row['mine']);
            }
        }
    }

    public function test_finished_leave_is_hidden_but_ongoing_and_upcoming_are_listed_in_date_order(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-10', '2026-09-12');            // sudah lewat
        $this->leave($this->p['hrd'], '2026-09-30', '2026-09-30');              // akan datang
        $this->leave($this->p['aldora'], '2026-09-20', '2026-09-22');           // sedang berlangsung

        $rows = $this->rows($this->p['owner']);

        $this->assertSame([$this->p['aldora']->name, $this->p['hrd']->name], $rows->pluck('name')->all());
    }

    public function test_ongoing_leave_opens_today_and_upcoming_leave_opens_its_first_day(): void
    {
        $this->leave($this->p['aldora'], '2026-09-19', '2026-09-23');  // mulai akhir pekan lalu, masih jalan
        $this->leave($this->p['hrd'], '2026-10-05', '2026-10-06');      // bulan depan

        $rows = $this->rows($this->p['owner'])->keyBy('name');

        $this->assertTrue($rows[$this->p['aldora']->name]['ongoing']);
        $this->assertSame('Sedang cuti', $rows[$this->p['aldora']->name]['badge']);
        $this->assertSame(
            route('employee.workTracker.calendar', ['month' => '2026-09']) . '#hari-2026-09-21',
            $rows[$this->p['aldora']->name]['url'],
        );

        $this->assertFalse($rows[$this->p['hrd']->name]['ongoing']);
        $this->assertSame(
            route('employee.workTracker.calendar', ['month' => '2026-10']) . '#hari-2026-10-05',
            $rows[$this->p['hrd']->name]['url'],
        );
    }

    public function test_leave_crossing_into_the_next_month_still_opens_the_month_it_is_active_in(): void
    {
        // Mulai kemarin di bulan lalu relatif ke "hari ini"? Di sini: mulai bulan ini, selesai bulan depan.
        $this->leave($this->p['hrd'], '2026-09-29', '2026-10-02');

        $row = $this->rows($this->p['owner'])->first();

        $this->assertSame('2026-09', $row['group']);
        $this->assertSame('29 Sep – 02 Oct', $row['range']);
        $this->assertStringContainsString('#hari-2026-09-29', $row['url']);
    }

    public function test_badges_say_when_the_leave_starts(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-22', '2026-09-22');   // besok
        $this->leave($this->p['hrd'], '2026-09-25', '2026-09-25');      // 4 hari lagi
        $this->leave($this->p['aldora'], '2026-10-20', '2026-10-20');   // masih jauh

        $badges = $this->rows($this->p['owner'])->pluck('badge', 'name');

        $this->assertSame('Besok', $badges[$this->p['gepeng']->name]);
        $this->assertSame('4 hari lagi', $badges[$this->p['hrd']->name]);
        $this->assertNull($badges[$this->p['aldora']->name]);
    }

    public function test_list_reaches_to_the_end_of_the_third_month_and_not_further(): void
    {
        $this->leave($this->p['gepeng'], '2026-11-30', '2026-11-30');   // masih masuk (akhir November)
        $this->leave($this->p['hrd'], '2026-12-01', '2026-12-01');      // di luar jangkauan

        $this->assertSame([$this->p['gepeng']->name], $this->rows($this->p['owner'])->pluck('name')->all());
    }

    public function test_only_approved_annual_and_personal_leave_is_listed(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-22', '2026-09-22', ['type' => 'izin_pribadi']);
        $this->leave($this->p['gepeng'], '2026-09-23', '2026-09-23', ['type' => 'izin_sakit']);
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24', ['type' => 'lainnya']);
        $this->leave($this->p['gepeng'], '2026-09-25', '2026-09-25', ['status' => 'pending']);
        $this->leave($this->p['gepeng'], '2026-09-26', '2026-09-26', ['status' => 'ditolak']);
        $this->leave($this->p['gepeng'], '2026-09-28', '2026-09-28', ['status' => 'dibatalkan']);

        $rows = $this->rows($this->p['aldora']);

        $this->assertCount(1, $rows);
        $this->assertSame('Izin Pribadi', $rows->first()['type']);
    }

    public function test_card_is_hidden_when_nobody_is_on_leave_and_shown_otherwise(): void
    {
        $this->seeSquashed($this->home($this->p['aldora']), 'Jadwal Cuti', false);

        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-25');
        $page = $this->home($this->p['aldora']);

        $this->seeSquashed($page, 'Jadwal Cuti');
        $this->seeSquashed($page, $this->p['gepeng']->name);
        $this->seeSquashed($page, 'Cuti Tahunan');
        $this->seeSquashed($page, '24 Sep – 25 Sep');
        $this->seeSquashed($page, 'Ketuk untuk lihat detailnya di kalender.');
    }

    public function test_leave_types_are_told_apart_by_badge_colors(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24', ['type' => 'cuti_tahunan']);
        $this->leave($this->p['hrd'], '2026-09-25', '2026-09-25', ['type' => 'izin_pribadi']);

        $page = $this->home($this->p['aldora']);
        $rows = $page->viewData('teamLeaves')->keyBy('type');

        $this->assertNotSame($rows['Cuti Tahunan']['type_fg'], $rows['Izin Pribadi']['type_fg']);
        $this->assertNotSame($rows['Cuti Tahunan']['type_bg'], $rows['Izin Pribadi']['type_bg']);
        foreach (['Cuti Tahunan', 'Izin Pribadi'] as $type) {
            $this->seeSquashed($page, 'style="background:' . $rows[$type]['type_bg'] . ';color:' . $rows[$type]['type_fg'] . '">' . $type . '</span>');
        }
    }

    public function test_each_row_links_to_the_shared_calendar_day_popup(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-25');

        $this->seeSquashed(
            $this->home($this->p['aldora']),
            'href="' . route('employee.workTracker.calendar', ['month' => '2026-09']) . '#hari-2026-09-24"',
        );
    }

    public function test_own_leave_gets_the_you_tag_on_the_page(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-25');

        $this->seeSquashed($this->home($this->p['gepeng']), 'Kamu');
        $this->seeSquashed($this->home($this->p['aldora']), '>Kamu<', false);
    }

    public function test_more_than_five_rows_are_collapsed_behind_a_button(): void
    {
        foreach (range(22, 28) as $day) {
            $this->leave($this->p['gepeng'], "2026-09-{$day}", "2026-09-{$day}");
        }

        $page = $this->home($this->p['aldora']);

        $this->seeSquashed($page, 'Lihat 2 lagi');
        $this->seeSquashed($page, '🌴 7 jadwal');
    }

    public function test_reason_and_sick_leave_never_reach_the_home_page(): void
    {
        $this->leave($this->p['gepeng'], '2026-09-24', '2026-09-24', ['reason' => 'ALASAN-PRIBADI']);
        $this->leave($this->p['hrd'], '2026-09-25', '2026-09-25', ['type' => 'izin_sakit', 'reason' => 'DEMAM-RAHASIA']);

        $page = $this->home($this->p['aldora']);

        $this->seeSquashed($page, 'ALASAN-PRIBADI', false);
        $this->seeSquashed($page, 'DEMAM-RAHASIA', false);
        $this->seeSquashed($page, 'Izin Sakit', false);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('employee.home'))->assertRedirect(route('login'));
    }
}