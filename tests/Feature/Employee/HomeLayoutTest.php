<?php

namespace Tests\Feature\Employee;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Tata letak Home (2026-12-19): kartu Attendance selebar halaman, lalu
 * Kalender Cuti dan Jadwal Cuti sebelahan (tidak ada lagi ruang kosong di bawah Attendance).
 */
class HomeLayoutTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
    }

    public function test_attendance_spans_the_full_width_and_leave_cards_sit_side_by_side(): void
    {
        $viewer = User::factory()->create(['role' => 'karyawan', 'join_date' => '2025-01-06']);
        $colleague = User::factory()->create(['role' => 'karyawan', 'join_date' => '2025-01-06']);
        $day = now()->addDays(3)->toDateString();
        LeaveRequest::create([
            'user_id' => $colleague->id,
            'type' => 'cuti_tahunan',
            'start_date' => $day,
            'end_date' => $day,
            'work_days' => 1,
            'reason' => 'Tes',
            'status' => 'disetujui',
        ]);

        $html = $this->actingAs($viewer)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertStringContainsString('id="attendance-card"', $html);
        $this->assertStringContainsString('class="span-12 grid content-start gap-4"', $html);
        $this->assertStringNotContainsString('rows-2', $html);
        $this->assertMatchesRegularExpression('/app-leave span-7/', $html);
        $this->assertMatchesRegularExpression('/app-card span-5" id="cuti-tim"/', $html);
    }

    public function test_leave_calendar_takes_the_full_row_when_nobody_has_leave_scheduled(): void
    {
        $viewer = User::factory()->create(['role' => 'karyawan', 'join_date' => '2025-01-06']);

        $html = $this->actingAs($viewer)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/app-leave span-12/', $html);
        $this->assertStringNotContainsString('id="cuti-tim"', $html);
    }
}