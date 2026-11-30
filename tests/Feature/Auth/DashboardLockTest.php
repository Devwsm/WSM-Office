<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Kunci Dashboard: layar kunci, pengalihan kembali setelah dibuka, dan cakupannya
 * (area Owner, halaman modul, karyawan berakses modul).
 */
class DashboardLockTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    public function test_locked_dashboard_redirects_to_lock_screen_and_returns_after_unlock(): void
    {
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->post('/dashboard-lock/kunci')->assertRedirect(route('employee.home'));

        $this->get('/dashboard')->assertRedirect(route('dashboard.lock.show'));
        $this->get('/dashboard-lock')->assertOk();

        // Password salah ditolak dan tetap terkunci.
        $this->post('/dashboard-lock/buka', ['password' => 'salah'])->assertSessionHasErrors('password');
        $this->get('/dashboard')->assertRedirect(route('dashboard.lock.show'));

        // Password benar → kembali ke URL semula.
        $this->post('/dashboard-lock/buka', ['password' => 'password'])->assertRedirect(url('/dashboard'));
        $this->get('/dashboard')->assertOk();
    }

    public function test_lock_also_guards_owner_area_and_module_pages(): void
    {
        $company = $this->company();

        $this->actingAs($company['owner'])->post('/dashboard-lock/kunci');

        foreach (['/owner/dashboard', '/owner/employees', '/dashboard/kpi', '/absensi', '/persetujuan', '/rekrutmen/lowongan'] as $url) {
            $this->get($url)->assertRedirect(route('dashboard.lock.show'));
        }

        // App Mode (karyawan) bukan area manajemen, tetap terbuka.
        $this->get('/app/home')->assertOk();
    }

    public function test_employee_with_module_access_can_lock_the_dashboard_too(): void
    {
        $aldora = $this->company()['aldora'];

        $this->actingAs($aldora)->post('/dashboard-lock/kunci')->assertRedirect();
        $this->get('/dashboard/work')->assertRedirect(route('dashboard.lock.show'));

        $this->post('/dashboard-lock/buka', ['password' => 'password'])->assertRedirect(url('/dashboard/work'));
    }

    public function test_lock_screen_redirects_away_when_not_locked_and_cancel_goes_home(): void
    {
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->get('/dashboard-lock')->assertRedirect(route('dashboard.index'));

        $this->post('/dashboard-lock/kunci');
        $this->post('/dashboard-lock/batal')->assertRedirect(route('employee.home'));
    }

    public function test_unlock_screen_needs_login(): void
    {
        $this->get('/dashboard-lock')->assertRedirect('/login');
        $this->post('/dashboard-lock/buka', ['password' => 'x'])->assertRedirect('/login');
    }
}
