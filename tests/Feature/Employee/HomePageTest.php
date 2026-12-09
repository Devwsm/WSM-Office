<?php

namespace Tests\Feature\Employee;

use App\Models\Attendance;
use App\Models\Kpi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Home App Mode karyawan: render untuk semua role internal, KPI milik sendiri, metrik hari
 * ini/bulan ini, ulang tahun & anniversary tim, dan rekan yang sedang cuti.
 */
class HomePageTest extends TestCase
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

    public function test_home_renders_for_every_internal_role(): void
    {
        foreach ($this->p as $user) {
            $this->actingAs($user)->get(route('employee.home'))->assertOk();
        }
    }

    public function test_home_shows_kpi_of_the_logged_in_employee_only(): void
    {
        Kpi::create(['employee_id' => $this->p['gepeng']->id, 'title' => 'KPI Konten Gepeng', 'period' => '2026-Q3', 'target' => 100, 'current' => 60, 'status' => 'Active']);
        Kpi::create(['employee_id' => $this->p['aldora']->id, 'title' => 'KPI Milik Aldora', 'period' => '2026-Q3', 'target' => 100, 'current' => 10, 'status' => 'Active']);
        Kpi::create(['employee_id' => $this->p['gepeng']->id, 'title' => 'KPI Diarsipkan', 'period' => '2026-Q3', 'target' => 100, 'current' => 10, 'status' => 'Archived']);

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertOk()
            ->assertViewHas('kpis', fn($k) => $k->pluck('title')->all() === ['KPI Konten Gepeng'])
            ->assertSee('KPI Konten Gepeng')
            ->assertDontSee('KPI Milik Aldora');
    }

    public function test_home_metrics_today_and_this_month(): void
    {
        foreach (['2026-09-14', '2026-09-15'] as $date) {
            Attendance::create([
                'user_id' => $this->p['aldora']->id,
                'date' => $date,
                'session_number' => 1,
                'mode' => 'kantor',
                'clock_in_at' => "{$date} 09:30:00",
                'clock_out_at' => "{$date} 18:00:00"
            ]);
        }
        Attendance::create([
            'user_id' => $this->p['aldora']->id,
            'date' => '2026-09-21',
            'session_number' => 1,
            'mode' => 'wfh',
            'clock_in_at' => '2026-09-21 08:00:00'
        ]);

        $this->actingAs($this->p['aldora'])->get(route('employee.home'))
            ->assertOk()
            ->assertViewHas('daysPresentThisMonth', 3)
            ->assertViewHas('workedMinutesToday', 120) // 08:00 → 10:00 (waktu dibekukan)
            ->assertViewHas('latestAttendance', fn($rows) => $rows->count() === 3);
    }

    public function test_home_shows_upcoming_birthdays_and_anniversaries_of_the_team(): void
    {
        $this->p['gepeng']->update(['birth_date' => '1999-09-25']);

        $this->actingAs($this->p['aldora'])->get(route('employee.home'))
            ->assertOk()
            ->assertViewHas('teamMoments', fn($m) => $m->contains(fn($row) => $row['type'] === 'birthday' && $row['user']->is($this->p['gepeng']) && (int) $row['days'] === 4));
    }

    public function test_home_lists_team_members_on_approved_leave(): void
    {
        \App\Models\LeaveRequest::create([
            'user_id' => $this->p['gepeng']->id,
            'type' => 'cuti_tahunan',
            'start_date' => '2026-09-24',
            'end_date' => '2026-09-25',
            'work_days' => 2,
            'reason' => 'Liburan',
            'status' => 'disetujui',
        ]);

        $this->actingAs($this->p['aldora'])->get(route('employee.home'))
            ->assertViewHas('teamLeaves', fn($rows) => $rows->count() === 1
                && $rows->first()['name'] === $this->p['gepeng']->name
                && $rows->first()['mine'] === false);

        // Cuti sendiri ikut tampil, ditandai "mine" (detail lain di TeamLeaveListTest).
        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertViewHas('teamLeaves', fn($rows) => $rows->first()['mine'] === true);
    }
}