<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Penutupan otomatis sesi "lupa absen pulang": kantor vs lapangan, lembur disetujui,
 * jendela jam kerja normal, dan absen masuk lagi keesokan harinya.
 */
class AutoCloseSessionTest extends TestCase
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

    private function clockIn(array $overrides = [])
    {
        return $this->actingAs($this->employee)->post('/app/absensi/masuk', array_merge(
            ['mode' => 'kantor'],
            $this->officeCoordinates(),
            $overrides,
        ));
    }

    public function test_forgotten_office_session_from_yesterday_is_closed_at_normal_end_time(): void
    {
        $yesterday = Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-18',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-18 09:30:00',
        ]);

        $this->actingAs($this->employee)->get('/app/home')->assertOk();

        $yesterday->refresh();
        $this->assertTrue($yesterday->auto_closed);
        $this->assertSame('2026-09-18 20:00:00', $yesterday->clock_out_at->format('Y-m-d H:i:s'));
    }

    public function test_forgotten_session_with_approved_overtime_is_closed_at_end_of_day(): void
    {
        $row = Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-18',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-18 09:30:00',
        ]);
        OvertimeRequest::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-18',
            'reason' => 'Deadline rilis',
            'status' => 'disetujui',
        ]);

        $this->actingAs($this->employee)->get('/app/riwayat')->assertOk();

        $row->refresh();
        $this->assertTrue($row->auto_closed);
        $this->assertSame('23:59:59', $row->clock_out_at->format('H:i:s'));
    }

    public function test_forgotten_field_session_is_closed_at_end_of_day(): void
    {
        $row = Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-18',
            'session_number' => 1,
            'mode' => 'lapangan',
            'clock_in_at' => '2026-09-18 08:00:00',
        ]);

        $this->clockIn(); // reconcile jalan sebelum absen baru dicatat

        $this->assertSame('23:59:59', $row->fresh()->clock_out_at->format('H:i:s'));
    }

    public function test_todays_office_session_is_closed_once_the_normal_window_has_ended(): void
    {
        $row = Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-21',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-21 09:30:00',
        ]);

        // Masih sebelum 20:00 → dibiarkan terbuka.
        $this->actingAs($this->employee)->get('/app/home')->assertOk();
        $this->assertNull($row->fresh()->clock_out_at);

        // Lewat 20:00 → ditutup pukul 20:00 hari yang sama.
        $this->freezeWorkday('2026-09-21 21:15:00');
        $this->actingAs($this->employee)->get('/app/home')->assertOk();

        $row->refresh();
        $this->assertTrue($row->auto_closed);
        $this->assertSame('20:00', $row->clock_out_at->format('H:i'));
    }

    public function test_todays_field_session_stays_open_past_the_normal_window(): void
    {
        $row = Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-21',
            'session_number' => 1,
            'mode' => 'gigs',
            'clock_in_at' => '2026-09-21 18:00:00',
        ]);

        $this->freezeWorkday('2026-09-21 22:00:00');
        $this->actingAs($this->employee)->get('/app/home')->assertOk();

        $this->assertNull($row->fresh()->clock_out_at);
    }

    public function test_after_auto_close_the_employee_can_clock_in_again_next_day(): void
    {
        Attendance::create([
            'user_id' => $this->employee->id,
            'date' => '2026-09-18',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-18 09:30:00',
        ]);

        $this->clockIn()->assertSessionHas('status', 'Absen masuk berhasil dicatat.');
        $this->assertSame(2, Attendance::count());
    }
}
