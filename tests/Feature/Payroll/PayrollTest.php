<?php

namespace Tests\Feature\Payroll;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman Payroll: generate (gaji pokok + lembur − kurang jam), pilih karyawan, validasi,
 * generate ulang, penyesuaian, alur status draft → final → paid, hapus draft, dan akses modul.
 */
class PayrollTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->disk = Storage::fake('local');
        Storage::fake('public');
        $this->p = $this->company();
    }

    private function shortDay(User $u, string $date = '2026-09-15'): void
    {
        // 09:30–13:30 = 240 menit dari wajib 480 → kurang 240 menit = 4 blok jam.
        Attendance::create([
            'user_id' => $u->id,
            'date' => $date,
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => "{$date} 09:30:00",
            'clock_out_at' => "{$date} 13:30:00"
        ]);
    }

    public function test_generate_computes_base_plus_overtime_minus_shortage_for_everyone_with_a_salary(): void
    {
        $this->shortDay($this->p['aldora']);
        OvertimeRequest::create(['user_id' => $this->p['aldora']->id, 'date' => '2026-09-16', 'reason' => 'Rilis', 'status' => 'disetujui']);
        OvertimeRequest::create(['user_id' => $this->p['aldora']->id, 'date' => '2026-09-17', 'reason' => 'Pending', 'status' => 'pending']);
        $this->makeUser('karyawan', [], null, ['salary_base' => null]); // tanpa gaji → tidak di-generate

        $this->actingAs($this->p['manajer'])->get(route('dashboard.payroll.index', ['period' => '2026-09']))->assertOk();

        $this->post(route('dashboard.payroll.generate'), ['period' => '2026-09'])
            ->assertRedirect(route('dashboard.payroll.index', ['period' => '2026-09']))
            ->assertSessionHas('status', fn($m) => str_contains($m, '5 payroll berhasil digenerate untuk periode September 2026'));

        $this->assertSame(5, PayrollRecord::count());

        $aldora = PayrollRecord::where('user_id', $this->p['aldora']->id)->firstOrFail();
        $this->assertSame('draft', $aldora->status);
        $this->assertEquals(6000000, $aldora->base_salary);
        $this->assertEquals(40000, $aldora->overtime_amount);      // 1 lembur disetujui × 40.000
        $this->assertEquals(136363.64, $aldora->shortage_deduction); // 4 blok × 1 jam × (6.000.000 ÷ 22 ÷ 8 jam)
        $this->assertEquals(0, $aldora->absence_deduction);
        $this->assertEquals(5903636.36, $aldora->total);
        $this->assertSame($this->p['manajer']->id, $aldora->generated_by);

        $gepeng = PayrollRecord::where('user_id', $this->p['gepeng']->id)->firstOrFail();
        $this->assertEquals(6500000, $gepeng->total, 'Tanpa lembur & kekurangan jam, total = gaji pokok.');

        $this->assertDatabaseHas('audit_logs', ['action' => 'Payroll digenerate']);
    }

    public function test_generate_can_be_limited_to_selected_employees(): void
    {
        $this->actingAs($this->p['manajer'])->post(route('dashboard.payroll.generate'), [
            'period' => '2026-09',
            'employee_ids' => [$this->p['aldora']->id],
        ])->assertRedirect();

        $this->assertSame([$this->p['aldora']->id], PayrollRecord::pluck('user_id')->all());
    }

    public function test_generate_validation(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);

        $kanaya->post(route('dashboard.payroll.generate'), [])->assertSessionHasErrors('period');
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '09-2026'])->assertSessionHasErrors('period');
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09', 'employee_ids' => [9999]])->assertSessionHasErrors('employee_ids.0');

        $this->assertDatabaseCount('payroll_records', 0);
    }

    public function test_regenerate_overwrites_drafts_but_skips_finalised_records(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09']);

        $locked = PayrollRecord::where('user_id', $this->p['aldora']->id)->first();
        $locked->update(['status' => 'finalized']);

        // Gaji Gepeng naik → regenerate menimpa draft-nya, tapi tidak menyentuh yang final.
        $this->p['gepeng']->update(['salary_base' => 8000000]);
        $this->p['aldora']->update(['salary_base' => 9999999]);

        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09'])
            ->assertSessionHas('status', fn($m) => str_contains($m, '4 payroll berhasil digenerate') && str_contains($m, '1 dilewati'));

        $this->assertEquals(8000000, PayrollRecord::where('user_id', $this->p['gepeng']->id)->value('total'));
        $this->assertEquals(6000000, $locked->fresh()->base_salary, 'Payroll final tidak boleh ditimpa.');
        $this->assertSame(5, PayrollRecord::count(), 'Tidak boleh dobel.');
    }

    public function test_adjustment_changes_the_total_and_only_drafts_can_be_edited(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09', 'employee_ids' => [$this->p['gepeng']->id]]);
        $record = PayrollRecord::sole();

        $kanaya->get(route('dashboard.payroll.show', $record))->assertOk();

        $kanaya->patch(route('dashboard.payroll.update', $record), ['other_adjustment' => -250000, 'notes' => 'Potongan kasbon'])
            ->assertRedirect(route('dashboard.payroll.show', $record))
            ->assertSessionHas('status', 'Penyesuaian payroll disimpan.');

        $record->refresh();
        $this->assertEquals(-250000, $record->other_adjustment);
        $this->assertEquals(6250000, $record->total);
        $this->assertSame('Potongan kasbon', $record->notes);

        $kanaya->patch(route('dashboard.payroll.update', $record), ['other_adjustment' => 'banyak'])->assertSessionHasErrors('other_adjustment');

        $record->update(['status' => 'finalized']);
        $kanaya->patch(route('dashboard.payroll.update', $record), ['other_adjustment' => 999999])
            ->assertSessionHas('error', 'Payroll yang sudah difinalisasi/dibayar tidak bisa diubah lagi.');
        $this->assertEquals(-250000, $record->fresh()->other_adjustment);
    }

    public function test_status_flow_is_one_way_draft_final_paid(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09', 'employee_ids' => [$this->p['gepeng']->id]]);
        $record = PayrollRecord::sole();

        // Draft belum boleh ditandai dibayar.
        $kanaya->post(route('dashboard.payroll.mark-paid', $record))->assertSessionHas('error', 'Cuma payroll berstatus final yang bisa ditandai dibayar.');
        $this->assertSame('draft', $record->fresh()->status);

        $kanaya->post(route('dashboard.payroll.finalize', $record))->assertSessionHas('status');
        $this->assertSame('finalized', $record->fresh()->status);
        $kanaya->post(route('dashboard.payroll.finalize', $record))->assertSessionHas('error', 'Cuma payroll berstatus draft yang bisa difinalisasi.');

        // Final tidak boleh dihapus.
        $kanaya->delete(route('dashboard.payroll.destroy', $record))->assertSessionHas('error');
        $this->assertDatabaseCount('payroll_records', 1);

        $kanaya->post(route('dashboard.payroll.mark-paid', $record))->assertSessionHas('status');
        $this->assertSame('paid', $record->fresh()->status);
        $kanaya->post(route('dashboard.payroll.mark-paid', $record))->assertSessionHas('error');
        $kanaya->delete(route('dashboard.payroll.destroy', $record))->assertSessionHas('error');

        foreach (['Payroll difinalisasi', 'Payroll ditandai dibayar'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action]);
        }
    }

    public function test_draft_payroll_can_be_deleted(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $kanaya->post(route('dashboard.payroll.generate'), ['period' => '2026-09', 'employee_ids' => [$this->p['gepeng']->id]]);

        $kanaya->delete(route('dashboard.payroll.destroy', PayrollRecord::sole()))
            ->assertRedirect(route('dashboard.payroll.index', ['period' => '2026-09']))
            ->assertSessionHas('status', 'Payroll draft dihapus.');

        $this->assertDatabaseCount('payroll_records', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Payroll draft dihapus']);
    }

    public function test_payroll_is_only_for_users_with_the_payroll_module(): void
    {
        $record = PayrollRecord::create([
            'user_id' => $this->p['gepeng']->id,
            'period' => '2026-09',
            'base_salary' => 1,
            'overtime_amount' => 0,
            'shortage_deduction' => 0,
            'total' => 1,
            'status' => 'draft',
            'generated_by' => $this->p['owner']->id,
        ]);

        foreach (['hrd', 'aldora', 'gepeng'] as $who) {
            $u = $this->actingAs($this->p[$who]);
            $u->get(route('dashboard.payroll.index'))->assertForbidden();
            $u->get(route('dashboard.payroll.show', $record))->assertForbidden();
            $u->post(route('dashboard.payroll.generate'), ['period' => '2026-09'])->assertForbidden();
            $u->post(route('dashboard.payroll.finalize', $record))->assertForbidden();
            $u->delete(route('dashboard.payroll.destroy', $record))->assertForbidden();
        }

        $this->assertSame('draft', $record->fresh()->status);
    }

    public function test_payroll_view_only_access_cannot_generate_or_change_status(): void
    {
        $this->grant($this->p['hrd'], 'payroll', 'view');
        $record = PayrollRecord::create([
            'user_id' => $this->p['gepeng']->id,
            'period' => '2026-09',
            'base_salary' => 1,
            'overtime_amount' => 0,
            'shortage_deduction' => 0,
            'total' => 1,
            'status' => 'draft',
            'generated_by' => $this->p['owner']->id,
        ]);

        $rania = $this->actingAs($this->p['hrd']);
        $rania->get(route('dashboard.payroll.index'))->assertOk();
        $rania->get(route('dashboard.payroll.show', $record))->assertOk();
        $rania->post(route('dashboard.payroll.generate'), ['period' => '2026-09'])->assertForbidden();
        $rania->post(route('dashboard.payroll.finalize', $record))->assertForbidden();
        $rania->patch(route('dashboard.payroll.update', $record), ['other_adjustment' => 5])->assertForbidden();
    }

    /**
     * Regresi: `Carbon::createFromFormat('Y-m', '2026-11')` memakai HARI ini,
     * sehingga di tanggal 31 bulan November "meluap" ke Desember dan payroll /
     * riwayat salah bulan. Sekarang dipakai format '!Y-m' (mulai tanggal 1).
     */
    public function test_month_parameters_do_not_overflow_on_the_31st(): void
    {
        $this->freezeWorkday('2026-10-31 10:00:00');

        $this->actingAs($this->p['manajer'])->post(route('dashboard.payroll.generate'), ['period' => '2026-11', 'employee_ids' => [$this->p['gepeng']->id]])
            ->assertSessionHas('status', fn($m) => str_contains($m, 'November 2026'));

        $record = PayrollRecord::sole();
        $this->assertSame('2026-11', $record->period);
        $this->assertSame('November 2026', $record->periodLabel());

        $this->actingAs($this->p['gepeng'])->get(route('employee.attendance.history', ['bulan' => '2026-11']))
            ->assertViewHas('currentMonth', '2026-11')
            ->assertViewHas('prevMonth', '2026-10')
            ->assertViewHas('nextMonth', '2026-12');

        $this->actingAs($this->p['owner'])->get(route('attendance.recap.show', [$this->p['gepeng'], 'bulan' => '2026-11']))
            ->assertViewHas('currentMonth', '2026-11')
            ->assertViewHas('nextMonth', '2026-12');

        $this->actingAs($this->p['gepeng'])->get(route('employee.workTracker.calendar', ['month' => '2026-11']))->assertOk();
    }

    /** Payroll menghitung TANGGAL lembur berbeda, bukan jumlah baris. */
    public function test_payroll_counts_overtime_per_date_not_per_row(): void
    {
        foreach (['2026-09-16', '2026-09-16', '2026-09-17'] as $date) {
            OvertimeRequest::create(['user_id' => $this->p['aldora']->id, 'date' => $date, 'reason' => 'Rilis', 'status' => 'disetujui']);
        }

        $this->actingAs($this->p['manajer'])->post(route('dashboard.payroll.generate'), ['period' => '2026-09', 'employee_ids' => [$this->p['aldora']->id]])
            ->assertRedirect();

        $this->assertEquals(80000, PayrollRecord::sole()->overtime_amount, '2 tanggal berbeda × 40.000, bukan 3 baris.');
    }
}
