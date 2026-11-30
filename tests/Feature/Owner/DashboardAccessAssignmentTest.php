<?php

namespace Tests\Feature\Owner;

use App\Models\DashboardAccess;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pemberian akses modul dashboard per karyawan: Owner berakses penuh, level No Access/View/Manage
 * berlaku seketika, dan validasi level/modul.
 */
class DashboardAccessAssignmentTest extends TestCase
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

    public function test_owner_access_page_explains_owner_already_has_full_access(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        $owner->get(route('owner.employees.access.edit', $this->p['owner']))
            ->assertRedirect(route('owner.employees.index'))
            ->assertSessionHas('error', fn($m) => str_contains($m, 'Owner otomatis punya akses penuh'));

        $owner->patch(route('owner.employees.access.update', $this->p['owner']), ['access' => ['kpi' => 'view']])
            ->assertRedirect(route('owner.employees.index'));

        $this->assertSame(0, DashboardAccess::where('user_id', $this->p['owner']->id)->count());
    }

    public function test_granting_and_revoking_module_access_takes_effect_immediately(): void
    {
        $gepeng = $this->p['gepeng'];

        // Belum punya akses KPI.
        $this->actingAs($gepeng)->get(route('dashboard.kpi.index'))->assertForbidden();

        $this->actingAs($this->p['owner'])->get(route('owner.employees.access.edit', $gepeng))->assertOk();
        $this->patch(route('owner.employees.access.update', $gepeng), ['access' => ['work' => 'view', 'kpi' => 'view']])
            ->assertRedirect(route('owner.employees.index'))
            ->assertSessionHas('status', 'Dashboard access Gepeng berhasil diperbarui.');

        $this->assertDatabaseHas('dashboard_access', ['user_id' => $gepeng->id, 'module' => 'kpi', 'level' => 'view', 'granted_by' => $this->p['owner']->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Dashboard access diubah']);

        // View: bisa lihat, tidak bisa kelola.
        $this->actingAs($gepeng->fresh())->get(route('dashboard.kpi.index'))->assertOk();
        $this->get(route('dashboard.kpi.create'))->assertForbidden();

        // Naik ke manage.
        $this->actingAs($this->p['owner'])->patch(route('owner.employees.access.update', $gepeng), ['access' => ['work' => 'view', 'kpi' => 'manage']]);
        $this->actingAs($gepeng->fresh())->get(route('dashboard.kpi.create'))->assertOk();

        // Cabut semua.
        $this->actingAs($this->p['owner'])->patch(route('owner.employees.access.update', $gepeng), ['access' => []]);
        $this->assertSame(0, DashboardAccess::where('user_id', $gepeng->id)->count());
        $this->actingAs($gepeng->fresh())->get(route('dashboard.kpi.index'))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['detail' => 'Akses Gepeng diubah oleh Whisnu Santika — semua modul dicabut.']);
    }

    public function test_access_update_rejects_unknown_level_and_ignores_unknown_module(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        $owner->patch(route('owner.employees.access.update', $this->p['gepeng']), ['access' => ['kpi' => 'admin']])
            ->assertSessionHasErrors('access.kpi');

        $owner->patch(route('owner.employees.access.update', $this->p['gepeng']), ['access' => ['modul_gaib' => 'view']])
            ->assertRedirect(route('owner.employees.index'));

        $this->assertDatabaseMissing('dashboard_access', ['module' => 'modul_gaib']);
    }

    public function test_all_ten_modules_can_be_assigned(): void
    {
        $access = collect(array_keys(DashboardAccess::MODULES))->mapWithKeys(fn($m) => [$m => 'view'])->all();
        $this->assertCount(10, $access);

        $this->actingAs($this->p['owner'])->patch(route('owner.employees.access.update', $this->p['gepeng']), ['access' => $access]);

        $this->assertSame(10, DashboardAccess::where('user_id', $this->p['gepeng']->id)->count());
    }
}
