<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\OfficeSetting;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Support\TeamLeaves;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * WorkTrackerController (Employee)
 * ---------------------------------------------------------------------
 * App Mode (2026-09-09) — padanan `employeeTasksMarkup()` (My Work
 * Tracker, embedded di Home, lihat HomeController::index() &
 * employee/_work-tracker.blade.php) dan "Shared Workload Calendar"
 * (`calendar()` di bawah, padanan `renderEmployeeSharedCalendarV21` /
 * `v21EmployeeCalendarGrid` di prototype v32).
 *
 * KOREKSI (2026-09-13) — audit sebelumnya (komentar lama di sini)
 * bilang versi final prototype "cuma 14 hari ke depan, TANPA filter
 * Project/PIC". Itu SALAH — dikonfirmasi langsung dari screenshot app
 * prototype yang BENERAN JALAN (bukan cuma baca kode statis, yang
 * gampang ketuker banyaknya versi function senama v9/v18/v21 di file
 * yang sama): Shared Workload Calendar versi final itu FULL MONTH GRID
 * (Minggu-Sabtu, 6 baris) dengan navigasi bulan (←/Today/→), filter
 * Project & PIC, "weekly rhythm" strip (fokus kerja per hari
 * Senin-Jumat), task berwarna sesuai project, dan legend warna project
 * di bawah — persis `calendar()` versi ini sekarang.
 *
 * "My Work Tracker" = WorkItem yang user login jadi PIC-nya: PIC utama
 * (`pic_employee_id`) atau PIC tambahan (tabel `work_item_additional_pics`,
 * max 2) — lihat WorkItem::scopeForPic(). `additional_pic` (kolom string
 * bebas, BUKAN FK) sengaja TIDAK ikut nentuin "punya siapa" — gak bisa
 * dicocokkan ke user_id manapun, cuma catatan teks buat dibaca manusia.
 *
 * Ubah status/catatan (2026-10-11 & 2026-12-08): dikerjakan
 * Employee\MyWorkItemController (hanya PIC task itu). Kalender Bersama
 * memakai endpoint yang sama dari popup harian; `calendar()` di bawah
 * hanya menyiapkan data dan alamat simpannya, khusus untuk PIC-nya.
 *
 * "Weekly Rhythm" (`OfficeSetting::weeklyRhythm()`) — hari & fokus
 * kerja per hari SENGAJA hardcoded (prototype punya UI Owner buat ubah
 * ini per hari, WSM-Office belum ada tempat nyimpennya di DB). TAPI
 * jam kerjanya (2026-09-14, fix "belum pakai data asli") SEKARANG
 * ambil dari `OfficeSetting::current()` yang beneran (bukan angka
 * hardcoded terpisah yang bisa beda sama Pengaturan Kantor asli) —
 * kalau Owner ubah jam kerja di sana, kalender ini otomatis ikut
 * berubah. Hari WFH tetap "Flexible / remote" (gak ada kolom jam WFH
 * di OfficeSetting, itu bukan kebijakan berbasis jam).
 * "Project color" (2026-09-16) SEKARANG baca `$project->color` asli
 * (form "Kelola Projects" punya field Warna) lewat
 * `Project::colorFor()`/`contrastTextFor()` — sebelumnya warna
 * hardcoded/deterministik dari `project_id % jumlah palet` karena kolom
 * `color`-nya belum ada sama sekali (lihat migration
 * `add_color_to_projects_table`).
 * ---------------------------------------------------------------------
 */
class WorkTrackerController extends Controller
{
    /** Palet warna & kontras teks project sekarang dipusatkan di Project::nextPaletteColor()/colorFor()/contrastTextFor() — lihat catatan class di atas. */

    /**
     * "Shared Workload Calendar" — full month grid, padanan
     * `renderEmployeeSharedCalendarV21()`/`v21EmployeeCalendarGrid()`.
     * `?month=YYYY-MM` buat navigasi, `?project=` & `?pic=` buat filter.
     */
    public function calendar()
    {
        $monthParam = Request::query('month');
        // ?month= ngawur (diketik manual di URL) jatuh balik ke bulan ini, bukan error 500.
        try {
            $anchor = $monthParam
                ? Carbon::createFromFormat('!Y-m', $monthParam)->startOfMonth()
                : Carbon::today()->startOfMonth();
        } catch (\Exception) {
            $anchor = Carbon::today()->startOfMonth();
        }

        $projectFilter = Request::query('project') ? (int) Request::query('project') : null;
        $picFilter = Request::query('pic') ? (int) Request::query('pic') : null;
        // 2026-12-08 — filter status (tickbox, boleh lebih dari satu): ?status[]=Pending&status[]=Done
        $statusFilter = WorkItem::normalizeStatusFilter(Request::query('status'));

        // Fix (2026-09-14) — jam kerja WFO diambil dari OfficeSetting
        // ASLI (bukan hardcoded), biar sinkron sama Pengaturan Kantor.
        $office = OfficeSetting::current();
        // 2026-09-28 — rhythm (fokus/mode/jam per hari) dibaca dari
        // OfficeSetting::weeklyRhythm(), diubah lewat Weekly Rhythm
        // Settings di Timeline Calendar — tidak ada lagi salinan hardcode.
        $weeklyRhythm = $office->weeklyRhythm();

        // Grid 6 baris x 7 kolom (42 sel), mulai dari hari Minggu SEBELUM
        // tanggal 1 — persis pola `start=new Date(y,m,1-first.getDay())`
        // di prototype.
        $firstOfMonth = $anchor->copy();
        $gridStart = $firstOfMonth->copy()->subDays($firstOfMonth->dayOfWeek);

        $rangeEnd = $gridStart->copy()->addDays(41);
        // 2026-09-29 — pembatasan project per tim (Project::$visibility).
        // Prototype membiarkan kalender bersama terbuka penuh; di sini
        // project yang dibatasi ikut disembunyikan supaya pengaturannya
        // benar-benar berguna. Task milik sendiri selalu tetap tampil.
        /** @var User $viewer */
        $viewer = Auth::user();

        // 2026-12-08 — yang tidak punya akses dashboard Work hanya melihat task yang berkaitan
        // dengannya (PIC); yang punya akses (lihat/kelola) melihat semua yang boleh dilihatnya.
        // Lihat WorkItem::scopeSharedCalendarFor().
        $itemsByDate = WorkItem::query()
            ->sharedCalendarFor($viewer)
            ->whereBetween('due_date', [$gridStart->toDateString(), $rangeEnd->toDateString()])
            ->when($projectFilter, fn($q) => $q->where('project_id', $projectFilter))
            ->when($picFilter, fn($q) => $q->forPic($picFilter))
            ->withProgress($statusFilter)
            ->with(['pic', 'additionalPics', 'project'])
            ->get()
            ->groupBy(fn(WorkItem $item) => $item->due_date->toDateString());

        // 2026-12-08 — cuti tim ikut tampil di kalender (penanda di grid + popup info beserta alasannya),
        // untuk SEMUA karyawan apa pun aksesnya. Hanya cuti_tahunan/izin_pribadi yang disetujui
        // (App\Support\TeamLeaves). Filter Project/Status tidak berlaku untuk cuti; filter PIC
        // menyempitkan ke orang yang dipilih.
        $leavesByDate = TeamLeaves::byDate($gridStart, $rangeEnd, (int) $viewer->id, $picFilter);

        $weeks = collect(range(0, 5))->map(function (int $week) use ($gridStart, $itemsByDate, $leavesByDate, $anchor, $weeklyRhythm, $viewer) {
            return collect(range(0, 6))->map(function (int $dow) use ($week, $gridStart, $itemsByDate, $leavesByDate, $anchor, $weeklyRhythm, $viewer) {
                $date = $gridStart->copy()->addDays($week * 7 + $dow);
                $dateKey = $date->toDateString();
                $dayItems = $itemsByDate->get($dateKey, collect());

                return [
                    'key' => $dateKey,
                    'date' => $date,
                    'leaves' => collect($leavesByDate[$dateKey] ?? []),
                    'outside' => $date->month !== $anchor->month,
                    'isToday' => $date->isToday(),
                    'rhythm' => $weeklyRhythm[$date->dayOfWeek] ?? null,
                    // Daftar ini jadi sumber grid DAN popup harian. Secara umum hanya field
                    // tampilan: tanpa id, link, catatan, atau URL ubah. SATU pengecualian
                    // (2026-12-08): task yang penontonnya sendiri PIC-nya membawa catatan dan
                    // alamat simpan status/catatan, supaya PIC bisa memperbaruinya dari popup.
                    'items' => $dayItems->map(function (WorkItem $item) use ($viewer) {
                        $row = [
                            'title' => $item->title,
                            'project' => $item->project?->name,
                            'section' => $item->section,
                            'pic' => $item->allPics()->pluck('name')->implode(' · ') ?: null,
                            'progress' => $item->progress,
                            'priority' => $item->priority,
                            'focus' => $item->computedFocus(),
                            'done' => $item->progress === 'Done',
                            'color' => Project::colorFor($item->project),
                            'text' => Project::contrastTextFor(Project::colorFor($item->project)),
                        ];

                        if ($item->hasPic((int) $viewer->id)) {
                            $row += [
                                'mine' => true,
                                'notes' => $item->notes,
                                'progress_url' => route('employee.workItems.progress', $item),
                                'note_url' => route('employee.workItems.note', $item),
                            ];
                        }

                        return $row;
                    })->values(),
                ];
            });
        });

        // Data popup harian (satu JSON untuk seluruh grid), pola sama dengan Timeline
        // Calendar dashboard tetapi read-only. Dibangun dari item yang SUDAH lolos
        // visibleTo() di atas, jadi popup tidak pernah memuat lebih dari yang tampil di grid.
        $dayPopups = $weeks->flatten(1)->mapWithKeys(fn(array $cell) => [
            $cell['key'] => [
                'label' => $cell['date']->translatedFormat('l, j F Y'),
                'rhythm' => $cell['rhythm'] ? Arr::only($cell['rhythm'], ['focus', 'mode', 'hours']) : null,
                'items' => $cell['items']->all(),
                'leaves' => $cell['leaves']->all(),
            ],
        ]);

        $hasWorkAccess = $viewer->seesAllWork() || $viewer->canViewModule('work');
        $projects = Project::query()
            ->visibleTo($viewer)
            // Tanpa akses Work: pilihan project dan legenda hanya yang punya task miliknya.
            ->when(! $hasWorkAccess, fn($q) => $q->whereIn('projects.id', WorkItem::query()
                ->sharedCalendarFor($viewer)->whereNotNull('project_id')->select('work_items.project_id')))
            ->orderBy('name')
            ->get(['id', 'name', 'color']);
        $visibleItemIds = WorkItem::query()->sharedCalendarFor($viewer)->select('work_items.id');
        $picOptions = User::query()
            ->where(fn($q) => $q
                ->whereIn('id', WorkItem::query()->whereIn('id', $visibleItemIds)->whereNotNull('pic_employee_id')->select('pic_employee_id'))
                ->orWhereIn('id', DB::table('work_item_additional_pics')->whereIn('work_item_id', $visibleItemIds)->select('user_id')))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('employee.work-tracker.calendar', [
            'weeks' => $weeks,
            'dayPopups' => $dayPopups,
            'anchor' => $anchor,
            'projects' => $projects,
            'picOptions' => $picOptions,
            'projectFilter' => $projectFilter,
            'picFilter' => $picFilter,
            'statusFilter' => $statusFilter,
            'statusOptions' => WorkItem::PROGRESS_OPTIONS,
            // Akses kelola: tombol pintas ke Timeline Calendar (Work Control) untuk mengubah task apa pun.
            'canManageWork' => $viewer->seesAllWork() || $viewer->canManageModule('work'),
            'weeklyRhythm' => $weeklyRhythm,
            'projectColor' => fn(?int $id) => Project::colorFor($projects->firstWhere('id', $id)),
        ]);
    }
}