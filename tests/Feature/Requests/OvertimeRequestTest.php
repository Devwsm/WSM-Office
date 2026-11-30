<?php

namespace Tests\Feature\Requests;

use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pengajuan lembur dari App Mode: validasi tanggal/alasan, satu pengajuan aktif per tanggal,
 * pengajuan ulang setelah ditolak/dibatalkan, pembatalan, dan daftar milik sendiri.
 */
class OvertimeRequestTest extends TestCase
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

    private function submitOvertime(array $overrides = [])
    {
        return $this->actingAs($this->employee)->post(route('employee.overtime.store'), array_merge([
            'date' => '2026-09-22',
            'reason' => 'Mengejar deadline rilis',
        ], $overrides));
    }

    public function test_overtime_rejects_past_date_and_missing_reason(): void
    {
        $this->submitOvertime(['date' => '2026-09-20'])
            ->assertSessionHasErrors(['date' => 'Tanggal lembur nggak boleh tanggal yang udah lewat.']);
        $this->submitOvertime(['reason' => ''])->assertSessionHasErrors('reason');
        $this->submitOvertime(['date' => ''])->assertSessionHasErrors('date');

        $this->assertSame(0, OvertimeRequest::count());
    }

    public function test_valid_overtime_is_saved_as_pending_and_today_is_allowed(): void
    {
        $this->submitOvertime(['date' => '2026-09-21'])
            ->assertSessionHas('status')
            ->assertRedirect()->assertSessionHasNoErrors();

        $row = OvertimeRequest::sole();
        $this->assertSame('pending', $row->status);
        $this->assertSame('2026-09-21', $row->date->toDateString());
    }

    public function test_same_active_date_twice_is_rejected(): void
    {
        $this->submitOvertime()->assertRedirect()->assertSessionHasNoErrors();

        $this->submitOvertime()->assertSessionHasErrors(['date' => 'Kamu sudah punya pengajuan lembur aktif di tanggal ini.']);
        $this->assertSame(1, OvertimeRequest::count());
    }

    /**
     * Dulu: UNIQUE(user_id, date) di database membuat pengajuan ulang setelah
     * ditolak/dibatalkan meledak jadi error 500. Kini boleh; yang tetap
     * ditolak hanyalah pengajuan kedua selagi yang pertama masih aktif.
     */
    public function test_same_date_can_be_resubmitted_after_reject_or_cancel(): void
    {
        foreach (['ditolak', 'dibatalkan'] as $status) {
            OvertimeRequest::query()->delete();

            $this->submitOvertime()->assertRedirect()->assertSessionHasNoErrors();
            OvertimeRequest::query()->update(['status' => $status]);

            $this->submitOvertime()->assertRedirect()->assertSessionHasNoErrors();

            $this->assertSame(2, OvertimeRequest::count(), "Ajukan ulang setelah {$status}");
            $this->assertSame(1, OvertimeRequest::where('status', 'pending')->count());
        }

        // Selagi yang baru masih pending, pengajuan ketiga tetap ditolak.
        $this->submitOvertime()->assertSessionHasErrors(['date' => 'Kamu sudah punya pengajuan lembur aktif di tanggal ini.']);
    }

    public function test_overtime_can_be_cancelled_with_reason_by_its_owner_only(): void
    {
        $this->submitOvertime();
        $overtime = OvertimeRequest::sole();

        $this->actingAs($this->employee)->post(route('employee.overtime.cancel', $overtime), [])
            ->assertSessionHasErrors('cancellation_reason');

        $this->actingAs($this->makeUser())->post(route('employee.overtime.cancel', $overtime), ['cancellation_reason' => 'x'])
            ->assertForbidden();

        $this->actingAs($this->employee)->post(route('employee.overtime.cancel', $overtime), ['cancellation_reason' => 'Batal lembur'])
            ->assertSessionHas('status', 'Pengajuan lembur berhasil dibatalkan.');

        $this->assertSame('dibatalkan', $overtime->fresh()->status);
    }

    public function test_overtime_page_lists_only_own_requests(): void
    {
        $this->submitOvertime();
        OvertimeRequest::create(['user_id' => $this->makeUser()->id, 'date' => '2026-09-23', 'reason' => 'lain', 'status' => 'pending']);

        $this->actingAs($this->employee)->get(route('employee.overtime.index'))
            ->assertOk()
            ->assertViewHas('rows', fn($rows) => $rows->count() === 1);
    }
}
