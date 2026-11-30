<?php

namespace Tests\Feature\It;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman Audit Log (modul IT): daftar entri, hanya-baca, dan mencatat aksi dari aplikasi.
 */
class AuditLogPageTest extends TestCase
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

    public function test_audit_log_lists_entries_and_is_read_only(): void
    {
        AuditLog::record('Login sukses', 'Whisnu login.', $this->p['owner']);
        $entry = AuditLog::record('Backup sistem', 'Backup harian.', 'Sistem');

        $kanaya = $this->actingAs($this->p['manajer']); // it = view
        $kanaya->get(route('dashboard.it.index'))->assertOk()->assertSee('Login sukses')->assertSee('Backup sistem');

        $kanaya->post(route('dashboard.it.index'), ['action' => 'x'])->assertStatus(405);
        $kanaya->delete(route('dashboard.it.index'))->assertStatus(405);
        $this->assertDatabaseCount('audit_logs', 2);
        $this->assertNotNull($entry->fresh());
    }

    public function test_audit_log_captures_actions_made_through_the_app(): void
    {
        $this->actingAs($this->p['owner'])->post(route('owner.employees.store'), [
            'name' => 'Baru',
            'email' => 'baru@wsm.local',
            'password' => 'rahasia123',
            'role' => 'karyawan',
        ]);

        $this->actingAs($this->p['manajer'])->get(route('dashboard.it.index'))->assertOk()->assertSee('Karyawan ditambahkan');
    }
}
