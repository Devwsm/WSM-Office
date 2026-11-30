<?php

namespace Tests\Feature\Management;

use App\Models\Kpi;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * KPI: CRUD oleh pengelola modul, validasi, dan akses view-only.
 */
class KpiTest extends TestCase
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

    private function kpiPayload(array $o = []): array
    {
        return array_merge([
            'employee_id' => $this->p['gepeng']->id,
            'title' => 'Posting konten',
            'period' => '2026-Q3',
            'target' => 30,
            'current' => 12,
            'unit' => 'post',
            'weight' => 40,
            'due_date' => '2026-09-30',
            'status' => 'Active',
            'owner_note' => 'Fokus video pendek',
        ], $o);
    }

    public function test_kpi_crud_by_a_manager_of_the_module(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);

        $kanaya->get(route('dashboard.kpi.index'))->assertOk();
        $kanaya->get(route('dashboard.kpi.create'))->assertOk();
        $kanaya->post(route('dashboard.kpi.store'), $this->kpiPayload())->assertRedirect(route('dashboard.kpi.index'));

        $kpi = Kpi::sole();
        $this->assertSame('Posting konten', $kpi->title);
        $this->assertSame($this->p['manajer']->id, $kpi->created_by);
        $this->assertEquals(30, $kpi->target);

        $kanaya->get(route('dashboard.kpi.edit', $kpi))->assertOk();
        $kanaya->patch(route('dashboard.kpi.update', $kpi), $this->kpiPayload(['current' => 30, 'status' => 'Completed']))
            ->assertRedirect(route('dashboard.kpi.index'));
        $this->assertEquals(30, $kpi->fresh()->current);
        $this->assertSame('Completed', $kpi->fresh()->status);

        $kanaya->delete(route('dashboard.kpi.destroy', $kpi))->assertRedirect();
        $this->assertDatabaseCount('kpis', 0);
    }

    public function test_kpi_validation(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $post = fn(array $o) => $kanaya->post(route('dashboard.kpi.store'), $this->kpiPayload($o));

        $post(['employee_id' => 9999])->assertSessionHasErrors('employee_id');
        $post(['title' => ''])->assertSessionHasErrors('title');
        $post(['target' => -1])->assertSessionHasErrors('target');
        $post(['current' => 'banyak'])->assertSessionHasErrors('current');
        $post(['weight' => 101])->assertSessionHasErrors('weight');
        $post(['status' => 'Batal'])->assertSessionHasErrors('status');
        $post(['period' => ''])->assertSessionHasErrors('period');

        $this->assertDatabaseCount('kpis', 0);
    }

    public function test_kpi_view_only_user_can_read_but_not_change(): void
    {
        $kpi = Kpi::create($this->kpiPayload() + ['created_by' => $this->p['manajer']->id]);
        $rania = $this->actingAs($this->p['hrd']);

        $rania->get(route('dashboard.kpi.index'))->assertOk()->assertSee('Posting konten');
        $rania->get(route('dashboard.kpi.create'))->assertForbidden();
        $rania->post(route('dashboard.kpi.store'), $this->kpiPayload())->assertForbidden();
        $rania->get(route('dashboard.kpi.edit', $kpi))->assertForbidden();
        $rania->patch(route('dashboard.kpi.update', $kpi), $this->kpiPayload(['current' => 1]))->assertForbidden();
        $rania->delete(route('dashboard.kpi.destroy', $kpi))->assertForbidden();

        $this->assertEquals(12, $kpi->fresh()->current);
    }
}
