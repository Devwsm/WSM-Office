<?php

namespace Tests\Feature\Requests;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pengajuan izin/cuti dari App Mode: saldo cuti tahunan, validasi, status pending,
 * pembatalan, riwayat, batas pengajuan per menit, dan akses halaman pengajuan.
 * Hari "ini" dibekukan ke Senin 2026-09-21.
 */
class LeaveRequestTest extends TestCase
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

    private function leave(array $overrides = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'user_id' => $this->employee->id,
            'type' => 'cuti_tahunan',
            'start_date' => '2026-09-22',
            'end_date' => '2026-09-24',
            'work_days' => 3,
            'reason' => 'Liburan',
            'status' => 'pending',
        ], $overrides));
    }

    private function submitLeave(array $overrides = [])
    {
        return $this->actingAs($this->employee)->post(route('employee.leave.store'), array_merge([
            'type' => 'cuti_tahunan',
            'start_date' => '2026-09-22',
            'end_date' => '2026-09-24',
            'reason' => 'Liburan keluarga',
        ], $overrides));
    }

    public function test_leave_page_shows_annual_balance(): void
    {
        $this->actingAs($this->employee)->get(route('employee.leave.index'))
            ->assertOk()
            ->assertViewHas('remainingLeave', 12)
            ->assertViewHas('entitlement', 12);
    }

    public function test_leave_form_validation_rules(): void
    {
        $this->submitLeave(['start_date' => '2026-09-20', 'end_date' => '2026-09-22'])
            ->assertSessionHasErrors(['start_date' => 'Tanggal mulai nggak boleh tanggal yang udah lewat.']);

        $this->submitLeave(['start_date' => '2026-09-24', 'end_date' => '2026-09-22'])
            ->assertSessionHasErrors(['end_date' => 'Tanggal selesai nggak boleh sebelum tanggal mulai.']);

        $this->submitLeave(['reason' => ''])->assertSessionHasErrors('reason');
        $this->submitLeave(['type' => 'bolos'])->assertSessionHasErrors('type');
        $this->submitLeave(['reason' => str_repeat('x', 1001)])->assertSessionHasErrors('reason');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_annual_leave_over_the_remaining_balance_is_rejected_with_the_numbers(): void
    {
        // 2026-09-22 s/d 2026-10-14 = 17 hari kerja > jatah 12.
        $this->submitLeave(['start_date' => '2026-09-22', 'end_date' => '2026-10-14'])
            ->assertSessionHasErrors(['start_date' => 'Sisa jatah cuti tahunan kamu tinggal 12 hari kerja, pengajuan ini butuh 17 hari kerja.']);

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_valid_leave_is_saved_as_pending_with_weekends_excluded(): void
    {
        // Jumat 25 Sep – Selasa 29 Sep = Jum, Sen, Sel = 3 hari kerja.
        $this->submitLeave(['start_date' => '2026-09-25', 'end_date' => '2026-09-29'])
            ->assertSessionHas('status', 'Pengajuan berhasil dikirim, tunggu persetujuan atasan.')
            ->assertRedirect()->assertSessionHasNoErrors();

        $row = LeaveRequest::sole();
        $this->assertSame('pending', $row->status);
        $this->assertSame(3, $row->work_days);
        $this->assertSame($this->employee->id, $row->user_id);
    }

    public function test_pending_leave_does_not_reduce_the_balance_but_approved_does(): void
    {
        $leave = $this->leave();

        $this->assertSame(12, $this->employee->fresh()->remainingAnnualLeaveDays());

        $leave->approveBy($this->people['manajer']);
        $this->assertSame(9, $this->employee->fresh()->remainingAnnualLeaveDays());
    }

    public function test_sick_personal_and_other_leave_do_not_use_the_annual_quota(): void
    {
        foreach (['izin_sakit', 'izin_pribadi', 'lainnya'] as $type) {
            // 30 hari kerja jauh di atas jatah, tapi bukan cuti tahunan → boleh.
            $this->submitLeave(['type' => $type, 'start_date' => '2026-09-22', 'end_date' => '2026-11-02'])
                ->assertRedirect()->assertSessionHasNoErrors();
        }

        $this->assertSame(3, LeaveRequest::count());

        LeaveRequest::query()->update(['status' => 'disetujui']);
        $this->assertSame(12, $this->employee->fresh()->remainingAnnualLeaveDays());
    }

    public function test_cancel_requires_a_reason_and_restores_the_balance(): void
    {
        $leave = $this->leave(['status' => 'disetujui']);
        $this->assertSame(9, $this->employee->fresh()->remainingAnnualLeaveDays());

        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $leave), [])
            ->assertSessionHasErrors(['cancellation_reason' => 'Alasan pembatalan wajib diisi.']);
        $this->assertSame('disetujui', $leave->fresh()->status);

        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $leave), ['cancellation_reason' => 'Rencana batal'])
            ->assertSessionHas('status', 'Pengajuan berhasil dibatalkan.');

        $leave->refresh();
        $this->assertSame('dibatalkan', $leave->status);
        $this->assertSame('Rencana batal', $leave->cancellation_reason);
        $this->assertSame($this->employee->id, $leave->cancelled_by);
        $this->assertSame(12, $this->employee->fresh()->remainingAnnualLeaveDays());
    }

    public function test_pending_leave_can_be_cancelled_too(): void
    {
        $leave = $this->leave();

        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $leave), ['cancellation_reason' => 'Salah tanggal'])
            ->assertSessionHas('status');

        $this->assertSame('dibatalkan', $leave->fresh()->status);
    }

    public function test_rejected_or_already_finished_leave_cannot_be_cancelled(): void
    {
        $rejected = $this->leave(['status' => 'ditolak']);
        $past = $this->leave(['start_date' => '2026-09-14', 'end_date' => '2026-09-15', 'status' => 'disetujui']);

        foreach ([$rejected, $past] as $leave) {
            $this->actingAs($this->employee)->post(route('employee.leave.cancel', $leave), ['cancellation_reason' => 'x'])
                ->assertSessionHas('error', 'Pengajuan ini sudah tidak bisa dibatalkan.');
        }

        $this->assertSame('ditolak', $rejected->fresh()->status);
        $this->assertSame('disetujui', $past->fresh()->status);
    }

    public function test_cannot_cancel_someone_elses_leave(): void
    {
        $leave = $this->leave();
        $other = $this->people['gepeng'];

        $this->actingAs($other)->post(route('employee.leave.cancel', $leave), ['cancellation_reason' => 'iseng'])
            ->assertForbidden();

        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_leave_history_only_lists_own_requests(): void
    {
        $mine = $this->leave(['reason' => 'punya-aldora']);
        $other = $this->makeUser();
        LeaveRequest::create([
            'user_id' => $other->id,
            'type' => 'izin_sakit',
            'start_date' => '2026-09-22',
            'end_date' => '2026-09-22',
            'work_days' => 1,
            'reason' => 'punya-orang-lain',
            'status' => 'pending',
        ]);

        $this->actingAs($this->employee)->get(route('employee.leave.index'))
            ->assertOk()
            ->assertViewHas('rows', fn($rows) => $rows->count() === 1 && $rows->first()->is($mine));
    }

    /**
     * Mendokumentasikan kondisi SAAT INI: aplikasi belum
     * memvalidasi pengajuan tumpang tindih, sehingga dua pengajuan dengan
     * tanggal sama sama-sama tersimpan. Kalau validasi ditambahkan nanti,
     * tes ini akan gagal — ubah menjadi assertSessionHasErrors.
     */
    public function test_overlapping_leave_requests_are_currently_not_blocked(): void
    {
        $this->submitLeave(['type' => 'izin_pribadi'])->assertRedirect()->assertSessionHasNoErrors();
        $this->submitLeave(['type' => 'izin_pribadi'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, LeaveRequest::count());
    }

    public function test_request_pages_and_endpoints_require_login(): void
    {
        Auth::logout();

        foreach ([route('employee.leave.index'), route('employee.overtime.index'), route('employee.attendanceCorrection.index')] as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->post(route('employee.leave.store'), [])->assertRedirect('/login');
        $this->post(route('employee.overtime.store'), [])->assertRedirect('/login');
        $this->post(route('employee.attendanceCorrection.store'), [])->assertRedirect('/login');
    }

    public function test_leave_submission_is_throttled_at_ten_per_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->submitLeave(['type' => 'izin_pribadi'])->assertRedirect();
        }

        $this->submitLeave(['type' => 'izin_pribadi'])->assertStatus(429);
    }
}
