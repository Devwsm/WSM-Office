<?php

namespace Tests\Feature\System;

use App\Models\Kpi;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Import Center: template, preview → commit, validasi file/kolom/tanggal, token sekali pakai,
 * dan pembatasan akses untuk modul yang didukung.
 */
class ImportCenterTest extends TestCase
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

    /** Baca isi seluruh sel dari file .xlsx yang di-download sebagai array string. */
    private function cellsOf(TestResponse $response): array
    {
        $download = $response->baseResponse;

        if (! $download instanceof BinaryFileResponse) {
            throw new \UnexpectedValueException('Respons ini bukan file download.');
        }

        $sheet = IOFactory::load($download->getFile()->getPathname())->getActiveSheet();

        return collect($sheet->toArray(null, true, false, false))->flatten()->filter(fn($v) => $v !== null && $v !== '')->map(fn($v) => (string) $v)->values()->all();
    }

    public function test_import_templates_download_with_the_expected_headings(): void
    {
        $owner = $this->actingAs($this->p['owner']);
        $expected = [
            'work-tracker' => ['project', 'section', 'judul', 'tenggat', 'pic', 'progress', 'prioritas', 'catatan'],
            'kpi' => ['karyawan', 'judul_kpi', 'periode', 'target', 'capaian', 'satuan', 'bobot', 'tenggat', 'status', 'catatan_owner'],
            'budget' => ['project', 'kategori', 'item', 'anggaran', 'realisasi', 'catatan'],
            'employees' => ['nama', 'email', 'password', 'role', 'divisi', 'jabatan', 'tanggal_masuk', 'jatah_cuti', 'tanggal_lahir', 'gaji_pokok', 'target_jam_per_hari', 'tarif_lembur_flat'],
        ];

        foreach ($expected as $key => $headings) {
            $owner->get(route('dashboard.export-import.import.show', ['key' => $key]))->assertOk();

            $cells = $this->cellsOf($owner->get(route('dashboard.export-import.import.template', ['key' => $key])));
            foreach ($headings as $heading) {
                $this->assertContains($heading, $cells, "Template {$key} kehilangan kolom {$heading}");
            }
        }
    }

    public function test_import_is_only_available_for_the_four_implemented_modules_with_manage_access(): void
    {
        $this->actingAs($this->p['owner'])->get(route('dashboard.export-import.import.show', ['key' => 'royalty']))->assertNotFound();
        $this->get(route('dashboard.export-import.import.show', ['key' => 'modul-gaib']))->assertNotFound();

        // Level view (Rania: kpi view) & tanpa akses tidak boleh import.
        $this->actingAs($this->p['hrd'])->get(route('dashboard.export-import.import.show', ['key' => 'kpi']))->assertForbidden();
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.export-import.import.show', ['key' => 'work-tracker']))->assertForbidden();
        $this->actingAs($this->p['manajer'])->get(route('dashboard.export-import.import.show', ['key' => 'employees']))->assertForbidden();

        $this->actingAs($this->p['manajer'])->get(route('dashboard.export-import.import.show', ['key' => 'kpi']))->assertOk();
        $this->actingAs($this->p['aldora'])->get(route('dashboard.export-import.import.show', ['key' => 'work-tracker']))->assertOk();
    }

    private function csv(array $headings, array $rows, string $name = 'import.csv'): UploadedFile
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headings);
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);

        return UploadedFile::fake()->createWithContent($name, stream_get_contents($stream));
    }

    private function kpiHeadings(): array
    {
        return ['karyawan', 'judul_kpi', 'periode', 'target', 'capaian', 'satuan', 'bobot', 'tenggat', 'status', 'catatan_owner'];
    }

    private function preview(User $user, string $key, UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('dashboard.export-import.import.preview', ['key' => $key]), ['file' => $file]);
    }

    public function test_kpi_import_previews_valid_and_invalid_rows_and_commits_only_the_valid_ones(): void
    {
        $headings = ['karyawan', 'judul_kpi', 'periode', 'target', 'capaian', 'satuan', 'bobot', 'tenggat', 'status', 'catatan_owner'];
        $file = $this->csv($headings, [
            ['Gepeng', 'Posting konten', '2026-Q3', '30', '12', 'post', '40', '30/09/2026', 'Active', 'Fokus video'],
            ['aldora@wsm.local', 'Rilis single', '2026-Q3', '1', '', '', '', '', '', ''],
            ['Orang Fiktif', 'KPI hantu', '2026-Q3', '10', '0', '', '', '', '', ''],
            ['Gepeng', 'Target salah', '2026-Q3', 'banyak', '', '', '', '', '', ''],
        ]);

        $preview = $this->preview($this->p['manajer'], 'kpi', $file)->assertOk();
        $preview->assertViewHas('valid', fn($v) => count($v) === 2);
        $preview->assertViewHas('invalid', fn($i) => count($i) === 2);
        $this->assertDatabaseCount('kpis', 0); // preview belum menyimpan apa pun

        $token = $preview->viewData('token');
        $this->assertNotEmpty($token);

        $this->post(route('dashboard.export-import.import.commit', ['key' => 'kpi']), ['token' => $token])
            ->assertRedirect(route('dashboard.export-import.index'))
            ->assertSessionHas('status', fn($m) => str_contains($m, '2 baris berhasil diimport') && str_contains($m, '2 baris error'));

        $this->assertDatabaseCount('kpis', 2);
        $kpi = Kpi::where('title', 'Posting konten')->firstOrFail();
        $this->assertSame($this->p['gepeng']->id, $kpi->employee_id);
        $this->assertEquals(30, $kpi->target);
        $this->assertEquals(12, $kpi->current);
        $this->assertSame('2026-09-30', $kpi->due_date->toDateString());
        $this->assertSame('Active', Kpi::where('title', 'Rilis single')->value('status'), 'Status kosong → Active.');
    }

    public function test_commit_token_is_single_use_user_bound_and_required(): void
    {
        $file = $this->csv($this->kpiHeadings(), [['Gepeng', 'KPI', '2026-Q3', '10', '', '', '', '', '', '']]);
        $token = $this->preview($this->p['manajer'], 'kpi', $file)->viewData('token');
        $commit = fn(User $u, string $t) => $this->actingAs($u)->post(route('dashboard.export-import.import.commit', ['key' => 'kpi']), ['token' => $t]);

        $commit($this->p['manajer'], '')->assertStatus(422);
        $commit($this->p['owner'], $token)->assertStatus(410);          // token milik user lain
        $commit($this->p['manajer'], 'token-ngawur')->assertStatus(410);
        $this->assertDatabaseCount('kpis', 0);

        $commit($this->p['manajer'], $token)->assertRedirect(route('dashboard.export-import.index'));
        $commit($this->p['manajer'], $token)->assertStatus(410);        // dipakai ulang
        $this->assertDatabaseCount('kpis', 1);
    }

    public function test_import_file_validation(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $url = route('dashboard.export-import.import.preview', ['key' => 'kpi']);

        $kanaya->post($url, [])->assertSessionHasErrors(['file' => 'Pilih file Excel/CSV hasil isian template dulu.']);
        $kanaya->post($url, ['file' => UploadedFile::fake()->create('data.pdf', 10, 'application/pdf')])->assertSessionHasErrors(['file' => 'File harus format .xlsx, .xls, atau .csv.']);
        $kanaya->post($url, ['file' => UploadedFile::fake()->create('data.exe', 10)])->assertSessionHasErrors('file');
        $kanaya->post($url, ['file' => UploadedFile::fake()->create('besar.csv', 5121, 'text/csv')])->assertSessionHasErrors('file');
    }

    public function test_work_tracker_import_maps_project_pic_dates_and_defaults(): void
    {
        Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        $file = $this->csv(['project', 'section', 'judul', 'tenggat', 'pic', 'progress', 'prioritas', 'catatan'], [
            ['Album Q3', 'Marketing', 'Bikin teaser', '25/09/2026', 'Gepeng', 'On Development', 'High', 'Urgent'],
            ['', '', 'Task tanpa project', '', '', '', '', ''],
            ['Project Gaib', '', 'Project tidak ada', '', '', '', '', ''],
            ['', '', 'PIC tidak ada', '', 'Siapa Ini', '', '', ''],
            ['', '', 'Tanggal ngawur', 'besok', '', '', '', ''],
        ]);

        $preview = $this->preview($this->p['aldora'], 'work-tracker', $file)->assertOk();
        $preview->assertViewHas('valid', fn($v) => count($v) === 2);
        $preview->assertViewHas('invalid', fn($i) => count($i) === 3);

        $this->post(route('dashboard.export-import.import.commit', ['key' => 'work-tracker']), ['token' => $preview->viewData('token')])->assertRedirect();

        $this->assertDatabaseCount('work_items', 2);
        $teaser = WorkItem::where('title', 'Bikin teaser')->firstOrFail();
        $this->assertSame('Marketing', $teaser->section);
        $this->assertSame($this->p['gepeng']->id, $teaser->pic_employee_id);
        $this->assertSame('2026-09-25', $teaser->due_date->toDateString());
        $this->assertSame('On Development', $teaser->progress);

        $plain = WorkItem::where('title', 'Task tanpa project')->firstOrFail();
        $this->assertNull($plain->project_id);
        $this->assertSame('Pending', $plain->progress);
        $this->assertSame('OTHER', $plain->section);
        $this->assertSame($this->p['aldora']->id, $plain->created_by);
    }

    public function test_budget_import_requires_an_existing_project(): void
    {
        Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        $file = $this->csv(['project', 'kategori', 'item', 'anggaran', 'realisasi', 'catatan'], [
            ['Album Q3', 'Produksi', 'Studio', '5000000', '1000000', 'DP'],
            ['Album Q3', 'Promosi', 'Iklan', '2000000', '', ''],
            ['Project Gaib', 'Produksi', 'Mixing', '100', '', ''],
        ]);

        $preview = $this->preview($this->p['manajer'], 'budget', $file);
        $preview->assertViewHas('valid', fn($v) => count($v) === 2)->assertViewHas('invalid', fn($i) => count($i) === 1);

        $this->post(route('dashboard.export-import.import.commit', ['key' => 'budget']), ['token' => $preview->viewData('token')])->assertRedirect();

        $this->assertDatabaseCount('project_budgets', 2);
        $this->assertEquals(5000000, ProjectBudget::where('item', 'Studio')->value('budget'));
        $this->assertEquals(0, ProjectBudget::where('item', 'Iklan')->value('actual'));
    }

    public function test_employee_import_creates_accounts_that_can_log_in_and_rejects_bad_rows(): void
    {
        $headings = ['nama', 'email', 'password', 'role', 'divisi', 'jabatan', 'tanggal_masuk', 'jatah_cuti', 'tanggal_lahir', 'gaji_pokok', 'target_jam_per_hari', 'tarif_lembur_flat'];
        $file = $this->csv($headings, [
            ['Dewi Baru', 'dewi@wsm.local', 'rahasia123', 'karyawan', 'Creative', 'Editor', '01/10/2026', '12', '20/05/1999', '5500000', '8', '35000'],
            ['Eko Baru', 'eko@wsm.local', '', 'Karyawan', '', '', '', '', '', '', '', ''],
            ['Dobel Email', 'dewi@wsm.local', 'rahasia123', 'karyawan', '', '', '', '', '', '', '', ''],
            ['Email Sudah Ada', 'kanaya@wsm.local', 'rahasia123', 'karyawan', '', '', '', '', '', '', '', ''],
            ['Role Aneh', 'aneh@wsm.local', 'rahasia123', 'presiden', '', '', '', '', '', '', '', ''],
            ['Password Pendek', 'pendek@wsm.local', 'abc', 'karyawan', '', '', '', '', '', '', '', ''],
        ]);

        $preview = $this->preview($this->p['owner'], 'employees', $file)->assertOk();
        $preview->assertViewHas('valid', fn($v) => count($v) === 2)->assertViewHas('invalid', fn($i) => count($i) === 4);

        $this->post(route('dashboard.export-import.import.commit', ['key' => 'employees']), ['token' => $preview->viewData('token')])->assertRedirect();

        $this->assertSame(7, User::count());
        $dewi = User::where('email', 'dewi@wsm.local')->firstOrFail();
        $this->assertEquals(5500000, $dewi->salary_base);
        $this->assertSame('2026-10-01', $dewi->join_date->toDateString());

        // Password kosong → default "password".
        $this->post('/logout');
        $this->post('/login', ['email' => 'eko@wsm.local', 'password' => 'password'])->assertRedirect(route('employee.home'));
        $this->post('/logout');
        $this->post('/login', ['email' => 'dewi@wsm.local', 'password' => 'rahasia123'])->assertRedirect(route('employee.home'));
    }

    public function test_import_preview_is_throttled_at_ten_per_minute(): void
    {
        $file = fn() => $this->csv($this->kpiHeadings(), [['Gepeng', 'KPI', '2026-Q3', '10', '', '', '', '', '', '']]);

        for ($i = 0; $i < 10; $i++) {
            $this->preview($this->p['manajer'], 'kpi', $file())->assertOk();
        }

        $this->preview($this->p['manajer'], 'kpi', $file())->assertStatus(429);
    }

    /**
     * Dulu file tanpa kolom opsional (mis. tanpa `capaian`) meledak jadi error
     * 500 "Undefined array key". Kolom opsional yang hilang kini dianggap kosong.
     */
    public function test_import_with_missing_optional_columns_uses_defaults_instead_of_crashing(): void
    {
        $file = $this->csv(['karyawan', 'judul_kpi', 'periode', 'target'], [['Gepeng', 'KPI ringkas', '2026-Q3', '10']]);

        $preview = $this->preview($this->p['manajer'], 'kpi', $file)->assertOk();
        $preview->assertViewHas('valid', fn($v) => count($v) === 1)->assertViewHas('invalid', fn($i) => count($i) === 0);

        $this->post(route('dashboard.export-import.import.commit', ['key' => 'kpi']), ['token' => $preview->viewData('token')])->assertRedirect();

        $kpi = Kpi::where('title', 'KPI ringkas')->firstOrFail();
        $this->assertEquals(0, $kpi->current, 'Capaian kosong = 0.');
        $this->assertSame('Active', $kpi->status);
        $this->assertNull($kpi->due_date);
    }

    public function test_every_importer_accepts_a_file_with_only_the_required_columns(): void
    {
        Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);

        $cases = [
            [$this->p['aldora'], 'work-tracker', ['judul'], [['Task minimal']]],
            [$this->p['manajer'], 'budget', ['project', 'kategori', 'item', 'anggaran'], [['Album Q3', 'Produksi', 'Studio', '1000']]],
            [$this->p['manajer'], 'kpi', ['karyawan', 'judul_kpi', 'periode', 'target'], [['Gepeng', 'KPI', '2026-Q3', '5']]],
            [$this->p['owner'], 'employees', ['nama', 'email', 'role'], [['Minimal Baru', 'minimal@wsm.local', 'karyawan']]],
        ];

        foreach ($cases as [$user, $key, $headings, $rows]) {
            $this->preview($user, $key, $this->csv($headings, $rows))
                ->assertOk()
                ->assertViewHas('valid', fn($v) => count($v) === 1)
                ->assertViewHas('invalid', fn($i) => count($i) === 0);
        }
    }

    public function test_import_missing_a_required_column_is_stopped_with_a_clear_message(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $url = route('dashboard.export-import.import.preview', ['key' => 'kpi']);

        // `judul_kpi` hilang.
        $kanaya->post($url, ['file' => $this->csv(['karyawan', 'periode', 'target'], [['Gepeng', '2026-Q3', '10']])])
            ->assertRedirect()
            ->assertSessionHasErrors(['file' => 'Kolom wajib tidak ditemukan di file: judul_kpi. Pakai template terbaru dan jangan mengubah nama kolomnya.']);

        // Beberapa kolom hilang sekaligus (nama kolom berganti) → semuanya disebut.
        $kanaya->post($url, ['file' => $this->csv(['Nama Karyawan', 'judul_kpi', 'periode', 'sasaran'], [['Gepeng', 'KPI', '2026-Q3', '10']])])
            ->assertSessionHasErrors(['file' => 'Kolom wajib tidak ditemukan di file: karyawan, target. Pakai template terbaru dan jangan mengubah nama kolomnya.']);

        $this->assertDatabaseCount('kpis', 0);
    }

    public function test_missing_required_column_message_also_applies_to_the_other_importers(): void
    {
        $this->preview($this->p['owner'], 'employees', $this->csv(['nama', 'role'], [['Tanpa Email', 'karyawan']]))
            ->assertSessionHasErrors(['file' => 'Kolom wajib tidak ditemukan di file: email. Pakai template terbaru dan jangan mengubah nama kolomnya.']);

        $this->preview($this->p['manajer'], 'budget', $this->csv(['project', 'kategori', 'item'], [['Album Q3', 'Produksi', 'Studio']]))
            ->assertSessionHasErrors(['file' => 'Kolom wajib tidak ditemukan di file: anggaran. Pakai template terbaru dan jangan mengubah nama kolomnya.']);

        $this->preview($this->p['aldora'], 'work-tracker', $this->csv(['project', 'tenggat'], [['Album Q3', '30/09/2026']]))
            ->assertSessionHasErrors(['file' => 'Kolom wajib tidak ditemukan di file: judul. Pakai template terbaru dan jangan mengubah nama kolomnya.']);
    }

    /**
     * Dulu tanggal mustahil seperti 31/02/2026 "digulung" diam-diam jadi
     * 03/03/2026 dan barisnya dianggap valid. Kini ditolak dengan pesan jelas;
     * tanggal yang sah (termasuk 29 Februari tahun kabisat) tetap diterima.
     */
    public function test_impossible_dates_are_rejected_instead_of_silently_rolled_over(): void
    {
        $serial = (int) \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime('2026-09-30'));

        $expected = [
            '28/02/2026' => '2026-02-28',
            '29/02/2028' => '2028-02-29',     // kabisat
            '2026-09-30' => '2026-09-30',
            '30-09-2026' => '2026-09-30',
            (string) $serial => '2026-09-30', // angka serial Excel
            '31/02/2026' => null,             // Februari tidak punya tanggal 31
            '29/02/2026' => null,             // bukan tahun kabisat
            '31/04/2026' => null,
            '32/01/2026' => null,
            '15/13/2026' => null,             // bulan 13
            '31-31-2026' => null,
            '2026-02-30' => null,
            '00/00/0000' => null,
            '01/01/26' => null,               // tahun 26, bukan 2026
            'besok' => null,
        ];

        $rows = [];
        foreach (array_keys($expected) as $i => $date) {
            $rows[] = ['Gepeng', "KPI {$i}", '2026-Q3', '10', '', '', '', (string) $date, '', ''];
        }

        $preview = $this->preview($this->p['manajer'], 'kpi', $this->csv($this->kpiHeadings(), $rows))->assertOk();

        $accepted = collect($preview->viewData('valid'))->mapWithKeys(fn($r) => [$r['data']['title'] => $r['data']['due_date']]);
        $rejected = collect($preview->viewData('invalid'))->pluck('row')->all();

        foreach (array_values($expected) as $i => $wanted) {
            if ($wanted === null) {
                $this->assertContains($i + 2, $rejected, "Baris tanggal '" . array_keys($expected)[$i] . "' seharusnya ditolak");
            } else {
                $this->assertSame($wanted, $accepted["KPI {$i}"] ?? 'TIDAK-ADA', "Tanggal '" . array_keys($expected)[$i] . "'");
            }
        }

        $this->assertSame(5, $accepted->count());
        $this->assertSame(10, count($rejected));
    }

    public function test_impossible_dates_are_rejected_by_every_importer_that_reads_dates(): void
    {
        $headings = ['nama', 'email', 'password', 'role', 'divisi', 'jabatan', 'tanggal_masuk', 'jatah_cuti', 'tanggal_lahir', 'gaji_pokok', 'target_jam_per_hari', 'tarif_lembur_flat'];
        $this->preview($this->p['owner'], 'employees', $this->csv($headings, [
            ['Lahir Mustahil', 'a@wsm.local', '', 'karyawan', '', '', '', '', '31/02/1999', '', '', ''],
            ['Masuk Mustahil', 'b@wsm.local', '', 'karyawan', '', '', '31/04/2026', '', '', '', '', ''],
            ['Tanggal Sah', 'c@wsm.local', '', 'karyawan', '', '', '01/10/2026', '', '29/02/2000', '', '', ''],
        ]))->assertViewHas('valid', fn($v) => count($v) === 1 && $v[0]['data']['birth_date'] === '2000-02-29')
            ->assertViewHas('invalid', fn($i) => count($i) === 2);

        $this->preview($this->p['aldora'], 'work-tracker', $this->csv(['judul', 'tenggat'], [
            ['Tenggat mustahil', '31/06/2026'],
            ['Tenggat sah', '30/06/2026'],
        ]))->assertViewHas('valid', fn($v) => count($v) === 1 && $v[0]['data']['due_date'] === '2026-06-30')
            ->assertViewHas('invalid', fn($i) => count($i) === 1);
    }
}
