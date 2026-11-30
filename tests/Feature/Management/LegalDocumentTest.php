<?php

namespace Tests\Feature\Management;

use App\Models\LegalDocument;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Dokumen Legal: CRUD, filter kategori, badge segera berakhir, dan validasi.
 */
class LegalDocumentTest extends TestCase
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

    public function test_legal_documents_crud_category_filter_and_expiry_badge(): void
    {
        $kanaya = $this->grantLegalManage();

        $kanaya->get(route('dashboard.legal.create'))->assertOk();
        $kanaya->post(route('dashboard.legal.store'), ['category' => 'album', 'title' => 'Kontrak Album A', 'party' => 'Label X', 'file' => $this->pdf(), 'start_date' => '2026-01-01', 'end_date' => now()->addDays(10)->toDateString()])
            ->assertRedirect(route('dashboard.legal.index'));
        $kanaya->post(route('dashboard.legal.store'), ['category' => 'royalty', 'title' => 'Perjanjian Royalti B', 'file' => $this->pdf('r.pdf'), 'end_date' => now()->addYears(3)->toDateString()])
            ->assertRedirect();

        $album = LegalDocument::where('title', 'Kontrak Album A')->firstOrFail();
        $royalty = LegalDocument::where('title', 'Perjanjian Royalti B')->firstOrFail();

        $this->assertTrue($album->isExpiringSoon());
        $this->assertFalse($royalty->isExpiringSoon());

        $kanaya->get(route('dashboard.legal.index'))->assertOk()->assertSee('Kontrak Album A')->assertSee('Perjanjian Royalti B');
        $kanaya->get(route('dashboard.legal.index', ['category' => 'album']))->assertSee('Kontrak Album A')->assertDontSee('Perjanjian Royalti B');
        $kanaya->get(route('dashboard.legal.index', ['category' => 'royalty']))->assertSee('Perjanjian Royalti B')->assertDontSee('Kontrak Album A');

        $kanaya->get(route('dashboard.legal.edit', $album))->assertOk();
        $kanaya->patch(route('dashboard.legal.update', $album), ['category' => 'album', 'title' => 'Kontrak Album A (rev)'])->assertRedirect();
        $this->assertSame('Kontrak Album A (rev)', $album->fresh()->title);

        $oldPath = $album->file_path;
        $kanaya->patch(route('dashboard.legal.update', $album), ['category' => 'album', 'title' => 'Kontrak Album A (rev)', 'file' => $this->pdf('baru.pdf')]);
        $this->disk->assertMissing($oldPath);
        $this->disk->assertExists($album->fresh()->file_path);

        $kanaya->delete(route('dashboard.legal.destroy', $album))->assertRedirect();
        $this->disk->assertMissing($album->fresh()?->file_path ?? 'tidak-ada');
        $this->assertDatabaseCount('legal_documents', 1);
    }

    private function grantLegalManage()
    {
        $this->grant($this->p['manajer'], 'legal', 'manage');

        return $this->actingAs($this->p['manajer']->fresh());
    }

    public function test_legal_validation(): void
    {
        $kanaya = $this->grantLegalManage();
        $ok = ['category' => 'album', 'title' => 'X', 'file' => $this->pdf()];

        $kanaya->post(route('dashboard.legal.store'), array_merge($ok, ['category' => 'lainnya']))->assertSessionHasErrors('category');
        $kanaya->post(route('dashboard.legal.store'), array_merge($ok, ['title' => '']))->assertSessionHasErrors('title');
        $kanaya->post(route('dashboard.legal.store'), ['category' => 'album', 'title' => 'X'])->assertSessionHasErrors('file');
        $kanaya->post(route('dashboard.legal.store'), array_merge($ok, ['file' => UploadedFile::fake()->create('x.exe', 5)]))->assertSessionHasErrors('file');
        $kanaya->post(route('dashboard.legal.store'), array_merge($ok, ['start_date' => '2026-05-02', 'end_date' => '2026-05-01']))->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('legal_documents', 0);
    }
}
