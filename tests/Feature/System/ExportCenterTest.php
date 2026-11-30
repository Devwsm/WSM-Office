<?php

namespace Tests\Feature\System;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\EmployeeContract;
use App\Models\Kpi;
use App\Models\LegalDocument;
use App\Models\Meeting;
use App\Models\PayrollRecord;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\RoyaltyEntry;
use App\Models\User;
use App\Models\WorkItem;
use App\Support\ExportImport\ExportCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Export Center: menu per hak akses, seluruh export Excel/PDF (file sungguhan dibuat dan
 * dibaca ulang), isi data, dan pembatasan akses.
 */
class ExportCenterTest extends TestCase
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

    /** Isi semua tabel sumber export dengan satu baris agar tiap file punya data untuk diperiksa. */
    private function seedExportData(): array
    {
        $project = Project::create(['name' => 'Album Q3', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
        Attendance::create([
            'user_id' => $this->p['aldora']->id,
            'date' => '2026-09-15',
            'session_number' => 1,
            'mode' => 'kantor',
            'clock_in_at' => '2026-09-15 09:30:00',
            'clock_out_at' => '2026-09-15 18:00:00'
        ]);
        $payroll = PayrollRecord::create([
            'user_id' => $this->p['aldora']->id,
            'period' => '2026-09',
            'base_salary' => 6000000,
            'overtime_amount' => 0,
            'shortage_deduction' => 0,
            'total' => 6000000,
            'status' => 'draft',
            'generated_by' => $this->p['manajer']->id
        ]);
        Kpi::create(['employee_id' => $this->p['gepeng']->id, 'title' => 'Posting konten', 'period' => '2026-Q3', 'target' => 30, 'current' => 12, 'status' => 'Active']);
        ProjectBudget::create(['project_id' => $project->id, 'category' => 'Produksi', 'item' => 'Studio', 'budget' => 5000000, 'actual' => 1000000]);
        RoyaltyEntry::create(['title' => 'Single Hujan', 'period' => '2026-08', 'status' => 'Reported', 'gross' => 1000000, 'share_pct' => 40]);
        EmployeeContract::create(['employee_id' => $this->p['aldora']->id, 'file_path' => 'contracts/x.pdf', 'original_filename' => 'x.pdf', 'uploaded_by' => $this->p['owner']->id]);
        LegalDocument::create(['category' => 'album', 'title' => 'Kontrak Album A', 'file_path' => 'legal/a.pdf', 'original_filename' => 'a.pdf', 'created_by' => $this->p['owner']->id]);
        AuditLog::record('Uji export', 'Baris audit untuk export.', $this->p['owner']);
        $opening = \App\Models\JobOpening::create(['title' => 'Editor', 'slug' => 'editor', 'employment_type' => 'full_time', 'description' => 'x', 'status' => 'published']);
        \App\Models\JobApplication::create(['job_opening_id' => $opening->id, 'name' => 'Pelamar Uji', 'email' => 'pelamar@example.com', 'status' => 'baru']);
        WorkItem::create(['project_id' => $project->id, 'section' => 'General', 'item_no' => 1, 'title' => 'Task Uji', 'progress' => 'Pending', 'priority' => 'Medium', 'created_by' => $this->p['owner']->id]);
        $meeting = Meeting::create(['project_id' => $project->id, 'date' => '2026-09-21', 'agenda' => 'Rapat Uji', 'created_by' => $this->p['owner']->id]);

        return compact('payroll', 'meeting');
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

    public function test_menu_shows_only_the_exports_the_user_has_access_to(): void
    {
        $keys = fn(User $u) => collect($this->actingAs($u)->get(route('dashboard.export-import.index'))->assertOk()->viewData('catalog'))->keys()->sort()->values()->all();

        $this->assertSame(collect(ExportCatalog::CATALOG)->keys()->sort()->values()->all(), $keys($this->p['owner']));
        $this->assertSame(['attendance-recap', 'audit-log', 'budget', 'contracts', 'kpi', 'leave-recap', 'legal', 'payroll', 'royalty'], $keys($this->p['manajer']));
        $this->assertSame(['attendance-recap', 'kpi', 'leave-recap', 'recruitment-applicants'], $keys($this->p['hrd']));
        $this->assertSame(['meetings', 'work-tracker'], $keys($this->p['aldora']));
        $this->assertSame(['meetings', 'work-tracker'], $keys($this->p['gepeng']));
    }

    public function test_menu_needs_login(): void
    {
        $this->get(route('dashboard.export-import.index'))->assertRedirect('/login');
    }

    public function test_owner_can_preview_and_download_every_implemented_export(): void
    {
        $seed = $this->seedExportData();
        $owner = $this->actingAs($this->p['owner']);
        $count = 0;

        foreach (ExportCatalog::CATALOG as $key => $entry) {
            foreach ($entry['implemented_exports'] as $format) {
                $params = match ("{$key}:{$format}") {
                    'attendance-recap:pdf' => ['employee_id' => $this->p['aldora']->id, 'period' => '2026-09'],
                    'payroll:pdf' => ['payroll_id' => $seed['payroll']->id, 'period' => '2026-09'],
                    'meetings:pdf' => ['meeting_id' => $seed['meeting']->id],
                    default => ['period' => '2026-09'],
                };

                $owner->get(route('dashboard.export-import.preview', ['key' => $key, 'format' => $format] + $params))
                    ->assertOk();

                $download = $owner->get(route('dashboard.export-import.download', ['key' => $key, 'format' => $format] + $params));
                $download->assertOk();

                $format === 'pdf'
                    ? $this->assertStringContainsString('application/pdf', $download->headers->get('content-type'), "{$key} pdf")
                    : $this->assertStringContainsString('.xlsx', (string) $download->headers->get('content-disposition'), "{$key} excel");

                $count++;
            }
        }

        $this->assertGreaterThanOrEqual(15, $count);
    }

    public function test_excel_exports_contain_the_expected_data(): void
    {
        $this->seedExportData();
        $owner = $this->actingAs($this->p['owner']);
        $get = fn(string $key, array $q = []) => $this->cellsOf($owner->get(route('dashboard.export-import.download', ['key' => $key, 'format' => 'excel'] + $q)));

        $this->assertContains('Posting konten', $get('kpi'));
        $this->assertContains('Studio', $get('budget'));
        $this->assertContains('Single Hujan', $get('royalty'));
        $this->assertContains('Kontrak Album A', $get('legal'));
        $this->assertContains('Pelamar Uji', $get('recruitment-applicants'));
        $this->assertContains('Task Uji', $get('work-tracker'));
        $this->assertContains('Aldora', $get('payroll', ['period' => '2026-09']));
        $this->assertContains('Aldora', $get('attendance-recap', ['period' => '2026-09']));
        $this->assertContains('Uji export', $get('audit-log'));
    }

    public function test_employee_export_lists_everyone_but_never_leaks_password_hashes(): void
    {
        $cells = $this->cellsOf($this->actingAs($this->p['owner'])->get(route('dashboard.export-import.download', ['key' => 'employees', 'format' => 'excel'])));

        foreach (['Aldora', 'Gepeng', 'Kanaya', 'Rania', 'owner@wsm.local'] as $expected) {
            $this->assertContains($expected, $cells);
        }

        $this->assertEmpty(array_filter($cells, fn($c) => str_starts_with($c, '$2y$') || str_contains($c, 'remember_token')), 'Hash password tidak boleh ikut ke file export.');
    }

    public function test_audit_log_export_respects_the_date_range(): void
    {
        AuditLog::record('Aksi lama', '-', $this->p['owner']);
        AuditLog::query()->update(['created_at' => '2026-08-01 10:00:00']);
        AuditLog::record('Aksi baru', '-', $this->p['owner']);

        $cells = $this->cellsOf($this->actingAs($this->p['manajer'])->get(route('dashboard.export-import.download', [
            'key' => 'audit-log',
            'format' => 'excel',
            'from' => '2026-09-01',
            'to' => '2026-09-30',
        ])));

        $this->assertContains('Aksi baru', $cells);
        $this->assertNotContains('Aksi lama', $cells);
    }

    public function test_attendance_recap_pdf_needs_an_employee_and_payroll_pdf_needs_a_record(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        $owner->get(route('dashboard.export-import.download', ['key' => 'attendance-recap', 'format' => 'pdf']))->assertStatus(422);
        $owner->get(route('dashboard.export-import.download', ['key' => 'payroll', 'format' => 'pdf', 'payroll_id' => 9999]))->assertNotFound();
        $owner->get(route('dashboard.export-import.download', ['key' => 'meetings', 'format' => 'pdf', 'meeting_id' => 9999]))->assertNotFound();
    }

    public function test_exports_are_forbidden_without_access_to_the_underlying_module(): void
    {
        $this->seedExportData();
        $url = fn(string $key, string $format = 'excel') => route('dashboard.export-import.download', ['key' => $key, 'format' => $format, 'period' => '2026-09']);

        $this->actingAs($this->p['hrd']);
        foreach (['payroll', 'budget', 'royalty', 'contracts', 'legal', 'audit-log', 'employees', 'work-tracker'] as $key) { // Rania: hanya people, kpi, recruitment
            $this->get($url($key))->assertForbidden();
        }

        $this->actingAs($this->p['aldora']);
        foreach (['kpi', 'payroll', 'attendance-recap', 'recruitment-applicants', 'employees'] as $key) {
            $this->get($url($key))->assertForbidden();
        }

        $this->actingAs($this->p['manajer'])->get($url('employees'))->assertForbidden(); // owner-only
        $this->get(route('dashboard.export-import.preview', ['key' => 'payroll', 'format' => 'excel']))->assertOk();
        $this->actingAs($this->p['hrd'])->get(route('dashboard.export-import.preview', ['key' => 'payroll', 'format' => 'excel']))->assertForbidden();
    }

    public function test_unknown_modules_and_formats_return_404(): void
    {
        $owner = $this->actingAs($this->p['owner']);

        $owner->get(route('dashboard.export-import.download', ['key' => 'modul-gaib', 'format' => 'excel']))->assertNotFound();
        $owner->get(route('dashboard.export-import.download', ['key' => 'kpi', 'format' => 'pdf']))->assertNotFound();   // KPI hanya Excel
        $owner->get(route('dashboard.export-import.download', ['key' => 'kpi', 'format' => 'docx']))->assertNotFound();
        $owner->get(route('dashboard.export-import.preview', ['key' => 'meetings', 'format' => 'excel']))->assertNotFound();
    }
}
