<?php

namespace Tests\Feature\Owner;

use App\Models\OfficeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pengaturan Kantor: tampilan, penyimpanan, toggle yang tidak dicentang, validasi, dan
 * dipakainya pengaturan baru pada absen masuk berikutnya.
 */
class OfficeSettingsTest extends TestCase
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

    private function settingPayload(array $overrides = []): array
    {
        return array_merge([
            'office_name' => 'WSM Office Baru',
            'address' => 'Jl. Contoh No. 1, Depok',
            'latitude' => -6.4,
            'longitude' => 106.9,
            'radius_meters' => 300,
            'geo_attendance_enabled' => '1',
            'enforce_radius' => '1',
            'work_start_time' => '09:00',
            'normal_end_time' => '18:00',
            'late_tolerance_minutes' => 10,
            'required_work_minutes' => 420,
            'payroll_work_days_divisor' => 24,
            'ceo_accent_color' => '#111111',
            'work_accent_color' => '#3558f4',
        ], $overrides);
    }

    public function test_office_settings_page_renders_and_saves_valid_input(): void
    {
        $this->actingAs($this->p['owner'])->get(route('owner.office-settings.edit'))->assertOk();

        $this->patch(route('owner.office-settings.update'), $this->settingPayload())
            ->assertSessionHas('status', 'Pengaturan kantor berhasil disimpan.');

        $setting = OfficeSetting::current();
        $this->assertSame('WSM Office Baru', $setting->office_name);
        $this->assertSame(300, (int) $setting->radius_meters);
        $this->assertSame('09:00:00', $setting->work_start_time);
        $this->assertSame('18:00:00', $setting->normal_end_time);
        $this->assertSame(24, $setting->payrollWorkDaysDivisor());
        $this->assertTrue($setting->geo_attendance_enabled);
        $this->assertSame(1, OfficeSetting::count(), 'Harus tetap satu baris (singleton).');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Pengaturan kantor diubah']);
    }

    public function test_unchecked_toggles_are_saved_as_off(): void
    {
        $payload = $this->settingPayload();
        unset($payload['geo_attendance_enabled'], $payload['enforce_radius']);

        $this->actingAs($this->p['owner'])->patch(route('owner.office-settings.update'), $payload)->assertRedirect();

        $setting = OfficeSetting::current();
        $this->assertFalse($setting->geo_attendance_enabled);
        $this->assertFalse($setting->enforce_radius);
    }

    public function test_office_settings_validation(): void
    {
        $owner = $this->actingAs($this->p['owner']);
        $patch = fn(array $o) => $owner->patch(route('owner.office-settings.update'), $this->settingPayload($o));

        $patch(['radius_meters' => 9])->assertSessionHasErrors('radius_meters');
        $patch(['radius_meters' => 5001])->assertSessionHasErrors('radius_meters');
        $patch(['radius_meters' => 10])->assertSessionHasNoErrors();
        $patch(['radius_meters' => 5000])->assertSessionHasNoErrors();
        $patch(['latitude' => 91])->assertSessionHasErrors('latitude');
        $patch(['longitude' => -181])->assertSessionHasErrors('longitude');
        $patch(['office_name' => ''])->assertSessionHasErrors('office_name');
        $patch(['address' => ''])->assertSessionHasErrors('address');
        $patch(['work_start_time' => '9 pagi'])->assertSessionHasErrors('work_start_time');
        $patch(['work_start_time' => '18:00', 'normal_end_time' => '09:00'])
            ->assertSessionHasErrors(['normal_end_time' => 'Jam selesai window kerja normal harus lebih besar dari jam mulai.']);
        $patch(['work_start_time' => '09:00', 'normal_end_time' => '09:00'])->assertSessionHasErrors('normal_end_time');
        $patch(['late_tolerance_minutes' => 121])->assertSessionHasErrors('late_tolerance_minutes');
        $patch(['required_work_minutes' => 59])->assertSessionHasErrors('required_work_minutes');
        $patch(['required_work_minutes' => 961])->assertSessionHasErrors('required_work_minutes');
        $patch(['payroll_work_days_divisor' => 0])->assertSessionHasErrors('payroll_work_days_divisor');
        $patch(['payroll_work_days_divisor' => 32])->assertSessionHasErrors('payroll_work_days_divisor');
        $patch(['ceo_accent_color' => 'merah'])->assertSessionHasErrors('ceo_accent_color');
        $patch(['work_accent_color' => '#12345'])->assertSessionHasErrors('work_accent_color');
    }

    public function test_changed_office_settings_are_used_by_the_very_next_clock_in(): void
    {
        $employee = $this->p['aldora'];
        $far = $this->farCoordinates();
        $clockIn = fn() => $this->actingAs($employee)->post(route('employee.attendance.clockIn'), ['mode' => 'kantor'] + $far);

        $clockIn()->assertSessionHas('status', fn($m) => str_contains($m, 'di luar radius'));

        // Owner memperbesar radius sampai 5 km lalu lokasi 11 km tetap di luar → naikkan titik kantor ke dekat lokasi.
        $this->actingAs($this->p['owner'])->patch(route('owner.office-settings.update'), $this->settingPayload([
            'latitude' => $far['lat'],
            'longitude' => $far['lng'],
            'radius_meters' => 100,
        ]))->assertRedirect();

        \App\Models\Attendance::query()->delete();

        $clockIn()->assertSessionHas('status', fn($m) => ! str_contains($m, 'di luar radius'));
        $this->assertTrue(\App\Models\Attendance::sole()->clock_in_within_radius);
    }
}
