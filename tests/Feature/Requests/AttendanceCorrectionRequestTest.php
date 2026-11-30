<?php

namespace Tests\Feature\Requests;

use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pengajuan koreksi presensi dari App Mode: validasi tanggal/jam, pembatalan hanya saat
 * pending oleh pemiliknya, dan daftar milik sendiri.
 */
class AttendanceCorrectionRequestTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $people;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->people = $this->company();
        $this->employee = $this->people['aldora'];
    }

    private function submitCorrection(array $overrides = [])
    {
        return $this->actingAs($this->employee)->post(route('employee.attendanceCorrection.store'), array_merge([
            'date' => '2026-09-18',
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:00',
            'requested_mode' => 'kantor',
            'reason' => 'Lupa absen karena listrik padam',
        ], $overrides));
    }

    public function test_correction_rejects_future_date_empty_times_and_bad_format(): void
    {
        $this->submitCorrection(['date' => '2026-09-22'])
            ->assertSessionHasErrors(['date' => 'Koreksi presensi cuma buat tanggal hari ini atau sebelumnya.']);

        $this->submitCorrection(['requested_clock_in' => null, 'requested_clock_out' => null])
            ->assertSessionHasErrors(['requested_clock_in' => 'Isi minimal salah satu: jam masuk atau jam pulang yang seharusnya.']);

        $this->submitCorrection(['requested_clock_in' => '9.30 pagi'])->assertSessionHasErrors('requested_clock_in');
        $this->submitCorrection(['requested_mode' => 'terbang'])->assertSessionHasErrors('requested_mode');
        $this->submitCorrection(['reason' => ''])->assertSessionHasErrors('reason');

        $this->assertSame(0, AttendanceCorrectionRequest::count());
    }

    public function test_valid_correction_is_saved_pending_and_today_or_only_one_time_is_allowed(): void
    {
        $this->submitCorrection()->assertSessionHas('status')->assertRedirect()->assertSessionHasNoErrors();
        $this->submitCorrection(['date' => '2026-09-21', 'requested_clock_out' => null])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, AttendanceCorrectionRequest::where('status', 'pending')->count());
    }

    public function test_correction_can_only_be_cancelled_while_pending_and_by_its_owner(): void
    {
        $this->submitCorrection();
        $correction = AttendanceCorrectionRequest::sole();
        $route = route('employee.attendanceCorrection.cancel', $correction);

        $this->actingAs($this->employee)->post($route, [])->assertSessionHasErrors('cancellation_reason');
        $this->actingAs($this->makeUser())->post($route, ['cancellation_reason' => 'x'])->assertForbidden();

        $this->actingAs($this->employee)->post($route, ['cancellation_reason' => 'Salah tanggal'])
            ->assertSessionHas('status', 'Pengajuan berhasil dibatalkan.');
        $this->assertSame('dibatalkan', $correction->fresh()->status);

        // Sudah bukan pending → tidak bisa dibatalkan lagi.
        $this->actingAs($this->employee)->post($route, ['cancellation_reason' => 'lagi'])
            ->assertSessionHas('error');
    }

    public function test_correction_page_lists_only_own_requests(): void
    {
        $this->submitCorrection();
        AttendanceCorrectionRequest::create([
            'user_id' => $this->makeUser()->id,
            'date' => '2026-09-17',
            'requested_clock_in' => '09:00',
            'requested_mode' => 'wfh',
            'reason' => 'lain',
            'status' => 'pending',
        ]);

        $this->actingAs($this->employee)->get(route('employee.attendanceCorrection.index'))
            ->assertOk()
            ->assertViewHas('rows', fn($rows) => $rows->count() === 1);
    }
}
