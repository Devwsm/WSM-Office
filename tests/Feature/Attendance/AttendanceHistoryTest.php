<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Riwayat absensi bulanan karyawan: hanya milik sendiri, fallback bulan berjalan, dan blok kurang jam.
 */
class AttendanceHistoryTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private User $employee;

    private FilesystemAdapter $private;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday(); // Senin 2026-09-21 10:00
        $this->officeSetting();
        $this->private = Storage::fake('local');
        Storage::fake('public');

        $this->employee = $this->makeUser('karyawan');
    }

    public function test_history_lists_only_own_records_of_the_selected_month(): void
    {
        $other = $this->makeUser('karyawan');

        foreach ([[$this->employee, '2026-09-10'], [$this->employee, '2026-08-12'], [$other, '2026-09-11']] as [$user, $date]) {
            Attendance::create([
                'user_id' => $user->id,
                'date' => $date,
                'session_number' => 1,
                'mode' => $user->is($this->employee) ? 'kantor' : 'wfh',
                'clock_in_at' => "{$date} 09:30:00",
                'clock_out_at' => "{$date} 18:00:00",
            ]);
        }

        $september = $this->actingAs($this->employee)->get('/app/riwayat')->assertOk();
        $september->assertViewHas('rows', fn($rows) => $rows->count() === 1 && $rows->first()->date->toDateString() === '2026-09-10');
        $september->assertViewHas('prevMonth', '2026-08');
        $september->assertViewHas('nextMonth', '2026-10');
        $september->assertViewHas('isCurrentMonth', true);

        $this->actingAs($this->employee)->get('/app/riwayat?bulan=2026-08')
            ->assertOk()
            ->assertViewHas('rows', fn($rows) => $rows->count() === 1 && $rows->first()->date->toDateString() === '2026-08-12')
            ->assertViewHas('isCurrentMonth', false);
    }

    public function test_history_falls_back_to_current_month_on_garbage_input(): void
    {
        $this->actingAs($this->employee)->get('/app/riwayat?bulan=ngawur')
            ->assertOk()
            ->assertViewHas('currentMonth', '2026-09');
    }

    public function test_history_shows_shortage_blocks_for_short_days(): void
    {
        // 09:30–13:30 = 240 menit dari wajib 480 → kurang 240 menit = 4 blok.
        Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-15',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-15 09:30:00',
            'clock_out_at' => '2026-09-15 13:30:00',
        ]);

        $this->actingAs($this->employee)->get('/app/riwayat')
            ->assertOk()
            ->assertViewHas('shortage', fn($s) => $s['total_shortage_minutes'] === 240 && $s['blocks'] === 4 && $s['remainder_minutes'] === 0);
    }
}
