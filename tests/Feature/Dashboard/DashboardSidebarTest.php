<?php

namespace Tests\Feature\Dashboard;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pengelompokan sidebar dashboard: Karyawan dan Access berada di grup CEO DASHBOARD.
 */
class DashboardSidebarTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->project = Project::create(['name' => 'Album Q4', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
    }

    public function test_sidebar_groups_karyawan_and_access_under_ceo_dashboard(): void
    {
        $html = $this->actingAs($this->p['owner'])->get(route('owner.dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString('· PEOPLE</p>', $html);
        $ceo = strpos($html, '1 · CEO DASHBOARD');
        $karyawan = strpos($html, 'Karyawan &amp; Access');
        $work = strpos($html, 'WORK CONTROL');

        $this->assertNotFalse($ceo);
        $this->assertNotFalse($karyawan);
        $this->assertTrue($ceo < $karyawan && $karyawan < $work, 'Karyawan & Access harus di dalam grup CEO DASHBOARD, sebelum WORK CONTROL.');
        $this->assertSame(1, substr_count($html, 'Karyawan &amp; Access'));
    }

    public function test_dashboard_lock_feature_is_gone(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('dashboard.lock.show'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('dashboard.lock.lock'));

        $this->actingAs($this->p['owner'])->get('/dashboard-lock')->assertNotFound();
        $this->post('/dashboard-lock/kunci')->assertStatus(404);

        $this->get(route('dashboard.index'))
            ->assertOk()
            ->assertDontSee('Kunci Dashboard')
            ->assertSee('Keluar');
    }
}