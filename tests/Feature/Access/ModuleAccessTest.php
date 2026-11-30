<?php

namespace Tests\Feature\Access;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pembatasan view vs manage di modul manajerial, serta Owner yang menjangkau semua modul.
 */
class ModuleAccessTest extends TestCase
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

    private function pdf(string $name = 'dokumen.pdf', int $kb = 20): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    // H14: view vs manage

    public function test_view_only_modules_hide_management_from_kanaya_and_payroll_is_closed_to_rania(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']); // legal & it = view

        $kanaya->get(route('dashboard.legal.index'))->assertOk();
        $kanaya->get(route('dashboard.legal.create'))->assertForbidden();
        $kanaya->post(route('dashboard.legal.store'), ['category' => 'album', 'title' => 'X', 'file' => $this->pdf()])->assertForbidden();
        $kanaya->get(route('dashboard.it.changelog.index'))->assertOk();
        $kanaya->get(route('dashboard.it.changelog.create'))->assertForbidden();
        $kanaya->post(route('dashboard.it.changelog.store'), ['version' => 'v1'])->assertForbidden();

        $this->actingAs($this->p['hrd'])->get('/dashboard/payroll')->assertForbidden();
        $this->actingAs($this->p['hrd'])->get(route('dashboard.legal.index'))->assertForbidden();
        $this->actingAs($this->p['hrd'])->get(route('dashboard.it.index'))->assertForbidden();
    }

    public function test_owner_reaches_every_module_index(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        foreach (['work', 'work.tracker', 'work.meetings', 'kpi', 'contracts', 'payroll', 'budget', 'royalty', 'legal', 'it', 'it.changelog'] as $name) {
            $owner->get(route("dashboard.{$name}.index"))->assertOk();
        }
    }
}
