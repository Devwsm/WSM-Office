<?php

namespace Tests\Feature\Management;

use App\Models\EmployeeContract;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Kontrak karyawan: validasi tipe & ukuran file, penggantian/penghapusan file, dan akses.
 */
class ContractTest extends TestCase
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

    // Akses file sudah dicakup PrivateFileAccessTest

    public function test_contract_upload_validation_rejects_wrong_types_and_oversize(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $post = fn(UploadedFile $f) => $kanaya->post(route('dashboard.contracts.store'), ['employee_id' => $this->p['aldora']->id, 'file' => $f]);

        $post(UploadedFile::fake()->create('virus.exe', 20, 'application/x-msdownload'))->assertSessionHasErrors('file');
        $post(UploadedFile::fake()->create('skrip.php', 5, 'text/x-php'))->assertSessionHasErrors('file');
        $post($this->pdf('besar.pdf', 10241))->assertSessionHasErrors('file'); // > 10 MB
        $kanaya->post(route('dashboard.contracts.store'), ['employee_id' => $this->p['aldora']->id])->assertSessionHasErrors('file');
        $kanaya->post(route('dashboard.contracts.store'), ['employee_id' => 9999, 'file' => $this->pdf()])->assertSessionHasErrors('employee_id');
        $kanaya->post(route('dashboard.contracts.store'), [
            'employee_id' => $this->p['aldora']->id,
            'file' => $this->pdf(),
            'start_date' => '2026-09-10',
            'end_date' => '2026-09-01',
        ])->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('employee_contracts', 0);
        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_contract_accepts_pdf_doc_and_images_up_to_10mb(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);

        foreach ([$this->pdf('a.pdf'), UploadedFile::fake()->create('b.docx', 50), UploadedFile::fake()->image('c.jpg'), $this->pdf('max.pdf', 10240)] as $file) {
            $kanaya->post(route('dashboard.contracts.store'), [
                'employee_id' => $this->p['aldora']->id,
                'file' => $file,
                'start_date' => '2026-01-01',
                'end_date' => '2027-01-01',
                'notes' => 'Kontrak tahunan',
            ])->assertRedirect(route('dashboard.contracts.index'))->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('employee_contracts', 4);
    }

    public function test_contract_edit_replaces_the_file_and_delete_removes_it(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $kanaya->post(route('dashboard.contracts.store'), ['employee_id' => $this->p['aldora']->id, 'file' => $this->pdf('lama.pdf')]);
        $contract = EmployeeContract::sole();
        $oldPath = $contract->file_path;
        $this->disk->assertExists($oldPath);

        $kanaya->get(route('dashboard.contracts.edit', $contract))->assertOk();

        // Edit tanpa file → file lama tetap.
        $kanaya->patch(route('dashboard.contracts.update', $contract), ['employee_id' => $this->p['aldora']->id, 'notes' => 'Catatan baru'])
            ->assertRedirect(route('dashboard.contracts.index'));
        $this->assertSame($oldPath, $contract->fresh()->file_path);
        $this->assertSame('Catatan baru', $contract->fresh()->notes);

        // Edit dengan file baru → file lama terhapus.
        $kanaya->patch(route('dashboard.contracts.update', $contract), ['employee_id' => $this->p['aldora']->id, 'file' => $this->pdf('baru.pdf')]);
        $contract->refresh();
        $this->assertNotSame($oldPath, $contract->file_path);
        $this->disk->assertMissing($oldPath);
        $this->disk->assertExists($contract->file_path);
        $this->assertSame('baru.pdf', $contract->original_filename);

        $kanaya->delete(route('dashboard.contracts.destroy', $contract))->assertRedirect();
        $this->disk->assertMissing($contract->file_path);
        $this->assertDatabaseCount('employee_contracts', 0);
    }

    public function test_contract_management_requires_manage_access(): void
    {
        $this->grant($this->p['gepeng'], 'contracts', 'view');
        $contract = EmployeeContract::create([
            'employee_id' => $this->p['aldora']->id,
            'file_path' => 'contracts/1/x.pdf',
            'original_filename' => 'x.pdf',
            'uploaded_by' => $this->p['owner']->id,
            'end_date' => now()->addDays(10)->toDateString(),
        ]);

        $g = $this->actingAs($this->p['gepeng']);
        $g->get(route('dashboard.contracts.index'))->assertOk();
        $g->get(route('dashboard.contracts.create'))->assertForbidden();
        $g->post(route('dashboard.contracts.store'), ['employee_id' => 1, 'file' => $this->pdf()])->assertForbidden();
        $g->get(route('dashboard.contracts.edit', $contract))->assertForbidden();
        $g->delete(route('dashboard.contracts.destroy', $contract))->assertForbidden();
    }
}
