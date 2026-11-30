<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Batas akses karyawan dan navigasi ke dashboard: daftar modul sesuai hak akses, tombol
 * masuk dashboard, halaman placeholder modul, sidebar, dan halaman 403 kustom.
 */
class DashboardNavigationTest extends TestCase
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

    public function test_regular_employee_is_blocked_from_owner_payroll_and_approval_areas(): void
    {
        foreach (['gepeng'] as $who) {
            $this->actingAs($this->p[$who]);

            foreach (['/owner/dashboard', '/dashboard/payroll', '/persetujuan', '/dashboard/kpi', '/dashboard/contracts', '/absensi', '/rekrutmen/lowongan', '/dashboard/export-import/kpi/import'] as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_dashboard_only_lists_the_modules_the_user_may_open(): void
    {
        $key = fn($response) => $response->viewData('modules')->pluck('key')->sort()->values()->all();

        $this->assertSame(
            collect(\App\Models\DashboardAccess::MODULES)->keys()->sort()->values()->all(),
            $key($this->actingAs($this->p['owner'])->get(route('dashboard.index'))->assertOk()),
        );
        $this->assertSame(['work'], $key($this->actingAs($this->p['gepeng'])->get(route('dashboard.index'))->assertOk()));
        $this->assertSame(
            ['budget', 'contracts', 'it', 'kpi', 'legal', 'payroll', 'people', 'royalty'],
            $key($this->actingAs($this->p['manajer'])->get(route('dashboard.index'))->assertOk()),
        );
        $this->assertSame(['kpi', 'people', 'recruitment'], $key($this->actingAs($this->p['hrd'])->get(route('dashboard.index'))->assertOk()));
    }

    public function test_employee_without_any_module_is_sent_back_to_app_home_from_the_dashboard(): void
    {
        $nobody = $this->makeUser('karyawan');

        $this->actingAs($nobody)->get(route('dashboard.index'))
            ->assertRedirect(route('employee.home'))
            ->assertSessionHas('error', 'Kamu belum punya akses dashboard modul apapun.');
    }

    public function test_dashboard_entry_button_only_shows_for_users_with_access(): void
    {
        $nobody = $this->makeUser('karyawan');

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertSee(route('dashboard.index'), false);
        $this->actingAs($nobody)->get(route('employee.home'))->assertDontSee(route('dashboard.index'), false);
    }

    public function test_placeholder_module_pages_and_unknown_modules(): void
    {
        // 'people' belum punya halaman sendiri di /dashboard/{module} → halaman placeholder generik.
        $this->actingAs($this->p['manajer'])->get('/dashboard/people')->assertOk();
        $this->get('/dashboard/modul-gaib')->assertForbidden();
        $this->actingAs($this->p['aldora'])->get('/dashboard/people')->assertForbidden();
    }

    public function test_sidebar_hides_the_attendance_recap_link_from_users_without_people_access(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.index'))
            ->assertOk()
            ->assertDontSee(route('attendance.recap.index'), false)
            ->assertDontSee(route('dashboard.payroll.index'), false);

        $this->actingAs($this->p['manajer'])->get(route('dashboard.kpi.index'))
            ->assertOk()
            ->assertSee(route('attendance.recap.index'), false);
    }

    public function test_forbidden_page_uses_the_custom_403_template(): void
    {
        $this->actingAs($this->p['gepeng'])->get('/owner/dashboard')
            ->assertForbidden()
            ->assertSee('Kamu tidak punya akses ke halaman ini');
    }
}
