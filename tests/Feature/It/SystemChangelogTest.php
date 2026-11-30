<?php

namespace Tests\Feature\It;

use App\Models\SystemChangelog;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * System Change Log (modul IT): CRUD dan daftar modul yang dipecah menjadi array.
 */
class SystemChangelogTest extends TestCase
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

    public function test_system_changelog_crud_and_module_list_is_split_into_an_array(): void
    {
        $this->grant($this->p['manajer'], 'it', 'manage');
        $kanaya = $this->actingAs($this->p['manajer']->fresh());
        $payload = fn(array $o = []) => array_merge([
            'version' => 'v2.1.0',
            'release_date' => '2026-09-30',
            'status' => 'Planned',
            'modules' => 'Payroll, KPI',
            'title' => 'Rilis Q3',
            'changes' => "Perbaikan payroll\nTambah export",
        ], $o);

        $kanaya->get(route('dashboard.it.changelog.index'))->assertOk();
        $kanaya->get(route('dashboard.it.changelog.create'))->assertOk();
        $kanaya->post(route('dashboard.it.changelog.store'), $payload())->assertRedirect(route('dashboard.it.changelog.index'));

        $log = SystemChangelog::sole();
        $this->assertSame('v2.1.0', $log->version);
        $this->assertIsArray($log->modules);
        $this->assertContains('Payroll', $log->modules);
        $this->assertIsArray($log->changes);
        $this->assertCount(2, $log->changes);

        $kanaya->get(route('dashboard.it.changelog.edit', $log))->assertOk();
        $kanaya->patch(route('dashboard.it.changelog.update', $log), $payload(['status' => 'Released', 'title' => 'Rilis Q3 final']))->assertRedirect();
        $this->assertSame('Released', $log->fresh()->status);

        $kanaya->delete(route('dashboard.it.changelog.destroy', $log))->assertRedirect();
        $this->assertDatabaseCount('system_changelogs', 0);

        $kanaya->post(route('dashboard.it.changelog.store'), $payload(['status' => 'Draft']))->assertSessionHasErrors('status');
        $kanaya->post(route('dashboard.it.changelog.store'), $payload(['version' => '']))->assertSessionHasErrors('version');
        $kanaya->post(route('dashboard.it.changelog.store'), $payload(['release_date' => 'kemarin']))->assertSessionHasErrors('release_date');
        $kanaya->post(route('dashboard.it.changelog.store'), $payload(['changes' => '']))->assertSessionHasErrors('changes');
    }
}
