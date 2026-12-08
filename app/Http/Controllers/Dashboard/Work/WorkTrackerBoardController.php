<?php

namespace App\Http\Controllers\Dashboard\Work;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Work\ProjectRequest;
use App\Http\Requests\Dashboard\Work\WorkItemRequest;
use App\Models\AuditLog;
use App\Support\Audit;
use App\Models\Project;
use App\Models\ProjectSection;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * WorkTrackerBoardController (Dashboard > Work Control)
 * ---------------------------------------------------------------------
 * Fase 9 lanjutan (audit ronde 6, 2026-09-09) — sisi ADMIN Work
 * Tracker: board kanban per `WorkItem::PROGRESS_OPTIONS`, CRUD Project,
 * assign PIC, drag-drop update progress. Padanan `renderAdminWorkBoard`
 * / `renderProjectManager` di prototype v18-v21 (fungsi ini gak pernah
 * ke-audit detail sebelumnya karena fokus audit ronde 1-5 selalu App
 * Mode karyawan — board ini KEBALIKANNYA, khusus yang punya
 * `module:work,manage`, BUKAN tampil di App Mode Home).
 *
 * ⚠️ SENGAJA dinamain "...BoardController", BUKAN "WorkTrackerController"
 * polos — nama itu udah dipakai `App\Http\Controllers\Employee\
 * WorkTrackerController` (Shared Calendar App Mode karyawan, dari Fase 9
 * awal). Nabrak nama bikin `use` statement di routes/web.php konflik
 * (Intelephense P1004 "Duplicate symbol declaration") — sudah pernah
 * kejadian di sesi ini, makanya nama akhirnya dipisah biar gak keulang.
 *
 * Beda dari "My Work Tracker" (kartu Home App Mode, sudah ada dari
 * Fase 9 awal): itu read-only, punya sendiri (`pic_employee_id` = diri
 * sendiri). Board ini CRUD penuh, semua task lintas PIC — makanya
 * digerbang `module:work` (dashboard_access), bukan otomatis semua
 * karyawan kayak kartu Home.
 *
 * Kolom board = `WorkItem::PROGRESS_OPTIONS` (Pending/On
 * Development/Follow Up/Confirmed/Done/Postpone) — SENGAJA bukan
 * `focus` (HARI INI/BESOK/dst), karena `focus` itu turunan due_date
 * (lihat `computedFocus()`), bukan status kerja yang bisa di-drag
 * manual. Prototype juga begitu: kanban-nya progress, badge focus cuma
 * pemanis di tiap card.
 * ---------------------------------------------------------------------
 */
class WorkTrackerBoardController extends Controller
{
    /** Pilihan filter Focus — urutan = dari yang paling mendesak. */
    public const FOCUS_OPTIONS = ['KELEWAT', 'HARI INI', 'BESOK', 'MINGGU INI', 'MINGGU DEPAN', 'AMAN', 'NOT URGENT', 'SELESAI'];

    private const NO_ACCESS = 'Tidak ada akses ke item di dalam section ini.';

    /**
     * Penjaga endpoint tulis: section terbatas tidak boleh diubah oleh orang yang
     * tidak punya akses, walau punya akses `work` Manage (Owner/Developer selalu
     * lolos). Tombolnya memang tidak tampil, tapi request langsung (ID ditebak)
     * harus tetap ditolak.
     */
    private function guardItem(Request $request, WorkItem $item): void
    {
        abort_unless($item->isAccessibleTo($request->user()), 403, self::NO_ACCESS);
    }

    private function guardSectionByName(Request $request, ?int $projectId, ?string $name): void
    {
        abort_unless(ProjectSection::userHasAccess($request->user(), $projectId, $name), 403, self::NO_ACCESS);
    }

    private function guardSection(Request $request, ProjectSection $section): void
    {
        $this->guardSectionByName($request, $section->project_id, $section->name);
    }

    /**
     * Work Tracker = task PER PROJECT (2026-09-28): kartu project ->
     * accordion section -> tabel item, meniru `trackerBoardMarkup()`
     * prototype v31. Menggantikan board kanban lama (keputusan Fase 9)
     * karena tim komplain cara list project & isinya beda dari prototype.
     */
    public function index(Request $request)
    {
        $projects = Project::query()->orderBy('name')->get();
        $employees = User::query()->orderBy('name')->get(['id', 'name']);

        // Tambal baris warna/urutan untuk section yang belum terdaftar, lalu
        // baca sekali: [project_id => [nama => ProjectSection]] terurut.
        ProjectSection::syncMissing();
        $viewer = $request->user();
        // Section terbatas (visibility per orang) tetap tampil sebagai baris TERKUNCI bagi yang tidak
        // berhak (isinya tidak dikirim sama sekali). PIC item di section itu otomatis berhak.
        // Daftar viewer ikut dimuat untuk dialog "Siapa yang bisa lihat" (Owner/Developer).
        $picMap = ProjectSection::picMap();
        $meta = ProjectSection::query()->with('viewers:id,name')->orderBy('sort_order')->orderBy('id')->get()
            ->each(function (ProjectSection $s) use ($viewer, $picMap) {
                $pics = $picMap[ProjectSection::picKey($s->project_id, $s->name)] ?? [];
                $s->setAttribute('pic_ids', $pics);
                $s->setAttribute('locked', ! $s->isVisibleTo($viewer, $pics));
            })
            ->groupBy('project_id')
            ->map(fn($rows) => $rows->keyBy('name'));

        // Semua filter boleh berisi BANYAK nilai sekaligus (dropdown checklist: ?project_id[]=1&project_id[]=2).
        // Nilai tunggal (?project_id=1, link lama dari kalender / Projects / sinkron sheet) tetap diterima.
        $selectedProjectIds = $this->idsParam($request, 'project_id');
        $selectedPics = $this->idsParam($request, 'pic');
        $selectedProgress = $this->optionsParam($request, 'progress', WorkItem::PROGRESS_OPTIONS);

        // Filter PIC/Progress menyembunyikan item — section kosong ikut
        // disembunyikan & tombol geser dimatikan (urutan penuh jadi tidak terlihat).
        // Focus = hasil `computedFocus()` (HARI INI/BESOK/KELEWAT/...), bukan kolom DB — difilter di PHP.
        $selectedFocus = $this->optionsParam($request, 'focus', self::FOCUS_OPTIONS);
        $filtering = (bool) ($selectedPics || $selectedProgress || $selectedFocus);

        // Tepat 1 project dipilih -> dipakai sebagai default project di form Tambah Task.
        $selectedProjectId = count($selectedProjectIds) === 1 ? $selectedProjectIds[0] : null;

        $all = WorkItem::query()->sectionVisibleTo($viewer)->with(['pic', 'additionalPics'])->orderBy('due_date')->orderBy('item_no')->get();

        // Kartu ringkasan bisa diklik dan membuka daftar yang disaring (Focus HARI INI / KELEWAT,
        // Progress Follow Up / Done). Hitungannya memakai aturan yang sama dengan filter Focus
        // (`computedFocus()`), supaya angka di kartu = jumlah baris yang tampil setelah diklik.
        $stats = [
            'today' => $all->filter(fn(WorkItem $i) => $i->computedFocus() === 'HARI INI')->count(),
            'overdue' => $all->filter(fn(WorkItem $i) => $i->computedFocus() === 'KELEWAT')->count(),
            'follow_up' => $all->where('progress', 'Follow Up')->count(),
            'done' => $all->where('progress', 'Done')->count(),
        ];

        $totals = $all->groupBy(fn(WorkItem $i) => $i->project_id ?? 0);

        // Section yang sudah ada per project (key 0 = tanpa project) — dipakai
        // dropdown Section di form Tambah/Edit Task. Dari SEMUA item, bukan
        // yang lolos filter, biar section tidak hilang dari form saat difilter.
        // Section terdaftar (urutan yang diatur, termasuk yang masih kosong)
        // lebih dulu, lalu section yang dipakai item tapi belum terdaftar.
        $sectionsByProject = $totals->map(
            fn($rows, $projectId) => collect($meta->get($projectId, collect())->reject(fn($s) => $s->locked)->keys())
                ->merge($rows->sortBy('id')->pluck('section')->filter(fn($s) => $s !== ''))
                ->unique()->values()->all()
        )->all();
        foreach ($meta as $projectId => $rows) {
            $sectionsByProject[$projectId] ??= $rows->reject(fn($s) => $s->locked)->keys()->values()->all();
        }

        $visible = $all
            ->when($selectedProjectIds, fn($c) => $c->whereIn('project_id', $selectedProjectIds))
            ->when($selectedPics, fn($c) => $c->filter(fn(WorkItem $i) => collect($selectedPics)->contains(fn(int $pic) => $i->hasPic($pic))))
            ->when($selectedProgress, fn($c) => $c->whereIn('progress', $selectedProgress))
            ->when($selectedFocus, fn($c) => $c->filter(fn(WorkItem $i) => in_array($i->computedFocus(), $selectedFocus, true)))
            ->groupBy(fn(WorkItem $i) => $i->project_id ?? 0);

        $cards = $projects
            ->when($selectedProjectIds, fn($c) => $c->whereIn('id', $selectedProjectIds))
            ->map(fn(Project $p) => $this->buildCard($p, $totals->get($p->id, collect()), $visible->get($p->id, collect()), $meta->get($p->id, collect()), $filtering))
            ->values();

        // Task tanpa project — kartu sendiri, cuma muncul kalau ada isinya (dan tidak sedang memilih project tertentu).
        if (! $selectedProjectIds && $visible->has(0)) {
            $cards->push($this->buildCard(null, $totals->get(0, collect()), $visible->get(0), collect(), $filtering));
        }

        return view('dashboard.work.tracker.index', [
            'projects' => $projects,
            'cards' => $cards,
            'stats' => $stats,
            'employees' => $employees,
            'sectionsByProject' => $sectionsByProject,
            'selectedProjectId' => $selectedProjectId,
            'selectedProjectIds' => $selectedProjectIds,
            'selectedPics' => $selectedPics,
            'selectedProgress' => $selectedProgress,
            'selectedFocus' => $selectedFocus,
            'focusOptions' => self::FOCUS_OPTIONS,
            'filtering' => $filtering,
        ]);
    }

    /**
     * Filter berisi ID (project, PIC): terima nilai tunggal ATAU array, buang yang bukan angka positif,
     * hilangkan duplikat. @return list<int>
     */
    private function idsParam(Request $request, string $key): array
    {
        return collect(Arr::wrap($request->query($key)))
            ->filter(fn($v) => is_scalar($v) && ctype_digit((string) $v) && (int) $v > 0)
            ->map(fn($v) => (int) $v)->unique()->values()->all();
    }

    /**
     * Filter berisi pilihan tetap (progress, focus): hanya nilai yang ada di `$allowed` yang dipakai,
     * urutan mengikuti `$allowed` (bukan urutan URL) supaya tampilan konsisten. @return list<string>
     */
    private function optionsParam(Request $request, string $key, array $allowed): array
    {
        $given = collect(Arr::wrap($request->query($key)))->filter(fn($v) => is_string($v))->all();

        return array_values(array_filter($allowed, fn(string $option) => in_array($option, $given, true)));
    }

    /**
     * Halaman menu "Projects" (sidebar Work Control) — daftar project +
     * tombol "Add New Project" yang buka MODAL (bukan split screen).
     */
    public function projects()
    {
        $projects = Project::query()
            ->with('lead:id,name')
            ->withCount([
                'workItems as items_total',
                'workItems as items_done' => fn($q) => $q->where('progress', 'Done'),
            ])
            ->orderBy('name')
            ->get();

        return view('dashboard.work.projects.index', [
            'projects' => $projects,
            'employees' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Susun 1 kartu project: progres (dari SEMUA item) + section.
     *
     * Urutan section: yang terdaftar di `project_sections` menurut urutan
     * yang diatur (section kosong ikut tampil kalau tidak sedang difilter),
     * lalu section yang dipakai item tapi belum terdaftar, terakhir item
     * tanpa section. `$meta` = [nama => ProjectSection] milik project ini.
     */
    private function buildCard(?Project $project, $allItems, $visibleItems, $meta, bool $filtering): array
    {
        $total = $allItems->count();
        $done = $allItems->where('progress', 'Done')->count();

        $groups = $visibleItems->groupBy(fn(WorkItem $i) => $i->section);
        $sections = collect();

        $lastManaged = $meta->count() - 1;

        foreach ($meta->values() as $index => $section) {
            $name = $section->name;
            $rows = $groups->get($name, collect());

            // Section terkunci: tampil sebagai baris "tidak ada akses" (tanpa isi, tanpa jumlah item),
            // disembunyikan saat filter aktif karena memang tidak ada yang bisa ditampilkan darinya.
            if ($section->locked) {
                if (! $filtering) {
                    $sections->push([
                        'name' => (string) $name,
                        'rows' => collect(),
                        'model' => $section,
                        'color' => $section->effectiveColor(),
                        'locked' => true,
                        'viewer_ids' => [],
                        'pic_ids' => [],
                        'is_first' => $index === 0,
                        'is_last' => $index === $lastManaged,
                    ]);
                }

                continue;
            }

            if ($rows->isNotEmpty() || ! $filtering) {
                $sections->push([
                    'name' => (string) $name,
                    'rows' => $rows,
                    'model' => $section,
                    'color' => $section->effectiveColor(),
                    'locked' => false,
                    'viewer_ids' => $section->viewers->pluck('id')->all(),
                    'pic_ids' => $section->pic_ids ?? [],
                    'is_first' => $index === 0,
                    'is_last' => $index === $lastManaged,
                ]);
            }
        }

        $groups->reject(fn($rows, $name) => $name === '' || $meta->has($name))
            ->map(fn($rows, $name) => ['name' => (string) $name, 'rows' => $rows, 'model' => null, 'color' => ProjectSection::defaultColorFor((string) $name), 'first' => $rows->min('id')])
            ->sortBy('first')
            ->each(fn($group) => $sections->push($group));

        if ($groups->has('')) {
            $sections->push(['name' => 'TANPA SECTION', 'rows' => $groups->get(''), 'model' => null, 'color' => ProjectSection::defaultColorFor('TANPA SECTION')]);
        }

        return [
            'project' => $project,
            'total' => $total,
            'done' => $done,
            'pct' => $total ? (int) round($done / $total * 100) : 0,
            'shown' => $visibleItems->count(),
            'sections' => $sections->values(),
        ];
    }

    // --- Project CRUD (modal "Kelola Projects" di board) ---

    public function storeProject(ProjectRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Project::uniqueSlugFrom($data['name']);
        // 2026-09-16 — sama alasan kenapa `slug` diisi eksplisit di sini
        // (bukan cuma andelin Project::booted()): hook `creating` TERNYATA
        // gak selalu keisi ke query INSERT (lihat ⚠️ di Project model),
        // jadi warna default juga diisi eksplisit di sini, bukan cuma
        // ngandelin hook.
        $data['color'] = $data['color'] ?: Project::nextPaletteColor();
        $data['created_by'] = $request->user()->id;

        $project = Project::create($data);

        AuditLog::record('Project ditambahkan', "Project \"{$project->name}\" dibuat. " . Audit::summary($project, Audit::labels('project')), $request->user());

        return back()->with('status', 'Project ditambahkan.');
    }

    public function updateProject(ProjectRequest $request, Project $project)
    {
        $changes = Audit::changes($project, $request->validated(), Audit::labels('project'));
        $project->update($request->validated());

        AuditLog::record('Project diperbarui', "Project \"{$project->name}\": {$changes}.", $request->user());

        return back()->with('status', 'Project diperbarui.');
    }

    public function destroyProject(Request $request, Project $project)
    {
        // Menghapus project melepas SEMUA task-nya ke "Tanpa Project" (di sana tidak ada visibility
        // section), jadi ditolak kalau ada section terkunci yang tidak boleh dibuka pengguna ini.
        $picMap = ProjectSection::picMap();
        $hasLocked = ProjectSection::query()->with('viewers:id')->where('project_id', $project->id)->get()
            ->contains(fn(ProjectSection $s) => ! $s->isVisibleTo($request->user(), $picMap[ProjectSection::picKey($s->project_id, $s->name)] ?? []));
        abort_if($hasLocked, 403, 'Project ini punya section terbatas yang tidak bisa kamu buka, jadi tidak bisa dihapus.');

        // WorkItem.project_id nullable (lihat migration) — hapus
        // project TIDAK ikut hapus task-nya, cuma lepas ikatan,
        // konsisten sama cara Meeting/ProjectBudget nunjuk ke Project.
        $taskCount = $project->workItems()->count();
        $project->workItems()->update(['project_id' => null]);
        $project->delete();

        AuditLog::record('Project dihapus', "Project \"{$project->name}\" dihapus; {$taskCount} task dipindah ke Tanpa Project.", $request->user());

        return back()->with('status', 'Project dihapus. Task yang nempel dipindah jadi "Tanpa Project".');
    }

    // --- Section CRUD (warna, urutan, tambah, hapus — per project) ---

    public function storeSection(Request $request, Project $project)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $name = trim($data['name']);

        // Unik per project, tanpa membedakan huruf besar/kecil ("Contract" = "CONTRACT").
        $exists = ProjectSection::query()->where('project_id', $project->id)
            ->get(['name'])->contains(fn($s) => mb_strtolower($s->name) === mb_strtolower($name));

        if ($name === '' || $exists) {
            return back()->withErrors(['name' => 'Section "' . $name . '" sudah ada di project ini.']);
        }

        ProjectSection::ensure($project->id, $name);

        AuditLog::record('Section ditambahkan', "Section \"{$name}\" ditambahkan di project \"{$project->name}\".", $request->user());

        return back()->with('status', 'Section ditambahkan.');
    }

    /**
     * Ubah warna dan/atau NAMA section (rename langsung dari header, 2026-10-20).
     *
     * `work_items.section` menyimpan nama sebagai teks, jadi rename = ubah baris
     * `project_sections` + seluruh item project itu yang memakai nama lama, dalam
     * satu transaksi (pakai query builder: tidak memicu hook WorkItem::saved yang
     * akan mendaftarkan section baru dobel). Visibility (viewer) menempel ke ID
     * section, jadi ikut terbawa. Nama harus unik per project (huruf besar/kecil
     * dianggap sama); mengganti kapitalisasi nama sendiri ("contract" → "CONTRACT") boleh.
     */
    public function updateSection(Request $request, ProjectSection $section)
    {
        $this->guardSection($request, $section);

        $data = $request->validate([
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/', 'required_without:name'],
            'name' => ['nullable', 'string', 'max:80', 'required_without:color'],
        ], [
            'name.max' => 'Nama section maksimal 80 karakter.',
        ]);

        $messages = [];

        if (! empty($data['color'])) {
            $oldColor = $section->color ?? 'bawaan';
            $section->update(['color' => strtolower($data['color'])]);

            AuditLog::record('Warna section diubah', "Section \"{$section->name}\" (project #{$section->project_id}): warna {$oldColor} → {$section->color}.", $request->user());
            $messages[] = 'Warna section diperbarui.';
        }

        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $newName = trim(preg_replace('/\s+/u', ' ', $data['name']));
            $oldName = $section->name;

            if ($newName === '') {
                return $this->sectionError($request, 'Nama section tidak boleh kosong.');
            }

            if ($newName !== $oldName) {
                // Unik per project tanpa membedakan huruf besar/kecil — selain section ini sendiri.
                $taken = ProjectSection::query()->where('project_id', $section->project_id)
                    ->whereKeyNot($section->id)->get(['name'])
                    ->contains(fn($s) => mb_strtolower($s->name) === mb_strtolower($newName));

                if ($taken) {
                    return $this->sectionError($request, 'Section "' . $newName . '" sudah ada di project ini.');
                }

                $moved = DB::transaction(function () use ($section, $oldName, $newName) {
                    $moved = WorkItem::query()->where('project_id', $section->project_id)
                        ->where('section', $oldName)->update(['section' => $newName]);
                    $section->update(['name' => $newName]);

                    return $moved;
                });

                AuditLog::record('Section diganti nama', "Section \"{$oldName}\" (project #{$section->project_id}) diganti nama menjadi \"{$newName}\"; {$moved} item ikut dipindah ke nama baru.", $request->user());
                $messages[] = 'Section diganti nama menjadi "' . $newName . '".';
            }
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'name' => $section->name, 'color' => $section->color]);
        }

        return back()->with('status', $messages ? implode(' ', $messages) : 'Tidak ada perubahan.');
    }

    /** Galat rename section: JSON (422) untuk fetch di tracker, redirect + pesan untuk form biasa. */
    private function sectionError(Request $request, string $message)
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message, 'errors' => ['name' => [$message]]], 422);
        }

        return back()->withErrors(['name' => $message]);
    }

    /**
     * Atur siapa saja yang boleh melihat section (2026-10-03). Daftar kosong
     * = section terbuka untuk semua. Owner/Developer selalu melihat semuanya.
     */
    public function updateSectionViewers(Request $request, ProjectSection $section)
    {
        // Assign visibility section = hak Owner & Developer saja. Akses `work,manage`
        // (mengelola task/section) sengaja TIDAK cukup untuk mengubah siapa yang boleh melihat.
        abort_unless($request->user()->isOwnerOrDeveloper(), 403, 'Hanya Owner dan Developer yang boleh mengatur visibility section.');

        $data = $request->validate([
            'access' => ['nullable', Rule::in(['all', 'selected'])],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $submitted = array_map('intval', $data['user_ids'] ?? []);
        // Tanpa pilihan `access`: daftar kosong = terbuka untuk semua (perilaku lama).
        $access = $data['access'] ?? ($submitted === [] ? 'all' : 'selected');

        // PIC item di section ini otomatis jadi viewer (di UI tercentang & terkunci), jadi
        // selalu ikut tersimpan walau checkbox-nya disabled dan tidak ikut terkirim.
        $ids = $access === 'all'
            ? []
            : array_values(array_unique(array_merge($submitted, $section->picUserIds())));

        // "Hanya orang tertentu" tapi tidak ada satu pun yang dipilih/PIC: jangan diam-diam membuka section.
        if ($access === 'selected' && $ids === []) {
            return back()->withErrors(['user_ids' => 'Pilih minimal satu orang, atau pilih "Terbuka untuk semua orang".']);
        }

        $section->viewers()->sync($ids);

        AuditLog::record(
            'Visibility section diubah',
            'Section "' . $section->name . '" (project #' . $section->project_id . ') ' . ($ids === [] ? 'dibuka untuk semua' : 'dibatasi untuk ' . count($ids) . ' orang (termasuk PIC)') . ' oleh ' . $request->user()->name . '.',
            $request->user()
        );

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'count' => count($ids)]);
        }

        return back()->with('status', $ids === [] ? 'Section terbuka untuk semua.' : 'Visibility section disimpan.');
    }

    /** Geser 1 posisi ke atas/bawah dalam urutan section project itu. */
    public function moveSection(Request $request, ProjectSection $section)
    {
        $this->guardSection($request, $section);

        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        $moved = false;

        DB::transaction(function () use ($section, $data, &$moved) {
            $ordered = ProjectSection::orderedFor($section->project_id);
            $index = $ordered->search(fn($s) => $s->id === $section->id);

            if ($index === false) {
                return;
            }

            $neighbor = $ordered->get($data['direction'] === 'up' ? $index - 1 : $index + 1);

            // Sudah di ujung: tidak ada yang digeser.
            if ($neighbor === null || ($data['direction'] === 'up' && $index === 0)) {
                return;
            }

            $current = $ordered[$index];
            [$a, $b] = [$current->sort_order, $neighbor->sort_order];
            $current->update(['sort_order' => $b]);
            $neighbor->update(['sort_order' => $a]);
            $moved = true;
        });

        if ($moved) {
            AuditLog::record('Urutan section diubah', "Section \"{$section->name}\" (project #{$section->project_id}) digeser " . ($data['direction'] === 'up' ? 'ke atas' : 'ke bawah') . '.', $request->user());
        }

        return back();
    }

    /**
     * Hapus section (padanan `deleteProjectSectionV26`): section KOSONG
     * langsung terhapus; kalau berisi item, item-itemnya IKUT terhapus dan
     * nama section harus diketik persis sebagai konfirmasi.
     */
    public function destroySection(Request $request, ProjectSection $section)
    {
        $this->guardSection($request, $section);

        $items = WorkItem::query()->where('project_id', $section->project_id)->where('section', $section->name);
        $count = (clone $items)->count();

        if ($count > 0) {
            $request->validate(
                ['confirm_name' => ['required', 'string', Rule::in([$section->name])]],
                ['confirm_name.in' => 'Nama section tidak cocok. Penghapusan dibatalkan.', 'confirm_name.required' => 'Ketik nama section untuk konfirmasi.']
            );
        }

        DB::transaction(function () use ($items, $section) {
            $items->delete();
            $section->delete();
        });

        AuditLog::record('Section dihapus', "Section \"{$section->name}\" (project #{$section->project_id}) dihapus bersama {$count} item di dalamnya.", $request->user());

        return back()->with('status', $count > 0
            ? 'Section "' . $section->name . '" dan ' . $count . ' item di dalamnya dihapus.'
            : 'Section "' . $section->name . '" dihapus.');
    }

    // --- WorkItem CRUD ---

    public function storeItem(WorkItemRequest $request)
    {
        $data = $request->validated();
        $this->guardSectionByName($request, $data['project_id'] ?? null, $data['section'] ?? null);
        $extraPicIds = $this->pullAdditionalPicIds($data);
        $data['created_by'] = $request->user()->id;
        $data['item_no'] = $this->nextItemNo($data['project_id'] ?? null, $data['section'] ?? null);

        $item = WorkItem::create($data);
        $this->syncAdditionalPics($item, $extraPicIds);

        AuditLog::record('Task ditambahkan', 'Task ' . Audit::summary($item, Audit::labels('work_item')) . '.', $request->user());

        return back()->with('status', 'Task ditambahkan.');
    }

    public function updateItem(WorkItemRequest $request, WorkItem $item)
    {
        $data = $request->validated();
        $this->guardItem($request, $item);
        // Dipindah ke section lain? Tujuannya juga harus section yang boleh dibuka.
        $this->guardSectionByName($request, $data['project_id'] ?? $item->project_id, $data['section'] ?? $item->section);
        $extraPicIds = $this->pullAdditionalPicIds($data);

        $changes = Audit::changes($item, $data, Audit::labels('work_item'));
        $item->update($data);
        $this->syncAdditionalPics($item, $extraPicIds);

        AuditLog::record('Task diperbarui', "Task \"{$item->title}\": {$changes}.", $request->user());

        return back()->with('status', 'Task diperbarui.');
    }

    public function destroyItem(Request $request, WorkItem $item)
    {
        $this->guardItem($request, $item);

        $summary = Audit::summary($item, Audit::labels('work_item'));
        $item->delete();

        AuditLog::record('Task dihapus', "Task dihapus: {$summary}.", $request->user());

        return back()->with('status', 'Task dihapus.');
    }

    /**
     * Drag-drop antar kolom board — padanan drop handler kanban di
     * prototype. Endpoint kecil terpisah dari updateItem() (yang butuh
     * WorkItemRequest lengkap) soalnya drag cuma ganti 1 kolom
     * (`progress`), dipanggil lewat fetch() JS di board, bukan submit
     * form biasa.
     */
    public function updateProgress(Request $request, WorkItem $item)
    {
        $this->guardItem($request, $item);

        $data = $request->validate([
            'progress' => ['required', Rule::in(WorkItem::PROGRESS_OPTIONS)],
        ]);

        $changes = Audit::changes($item, $data, Audit::labels('work_item'));
        $item->update($data);

        AuditLog::record('Progress task diubah', "Task \"{$item->title}\": {$changes}.", $request->user());

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * Edit satuan 1 kolom langsung dari tabel tracker (2026-10-03), tanpa
     * membuka form Edit: judul, tanggal, PIC utama, link. Progress & note
     * punya endpoint sendiri di atas/bawah. Hanya field yang dikirim yang diubah.
     */
    public function updateField(Request $request, WorkItem $item)
    {
        $this->guardItem($request, $item);

        $field = $request->validate([
            'field' => ['required', Rule::in(['title', 'due_date', 'pic_employee_id', 'link'])],
        ])['field'];

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'pic_employee_id' => ['nullable', 'exists:users,id'],
            'link' => ['nullable', 'url', 'max:255'],
        ];

        $value = $request->validate(['value' => $rules[$field]])['value'] ?? null;
        $value = is_string($value) ? trim($value) : $value;
        $value = ($value === '' || $value === null) ? null : $value;

        if ($field === 'title' && $value === null) {
            return response()->json(['message' => 'Judul tidak boleh kosong.'], 422);
        }

        $changes = Audit::changes($item, [$field => $value], Audit::labels('work_item'));

        DB::transaction(function () use ($item, $field, $value) {
            $item->update([$field => $value]);

            // Satu orang = satu peran: PIC utama baru tidak boleh sekaligus PIC tambahan.
            if ($field === 'pic_employee_id' && $value !== null) {
                $item->additionalPics()->detach((int) $value);
            }
        });

        AuditLog::record('Task diubah (edit cepat)', "Task \"{$item->title}\": {$changes}.", $request->user());

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'value' => $item->fresh()->{$field}]);
        }

        return back();
    }

    /** Simpan note inline dari tabel tracker (blur textarea) — fetch JSON. */
    public function updateNote(Request $request, WorkItem $item)
    {
        $this->guardItem($request, $item);

        $data = $request->validate(['notes' => ['nullable', 'string', 'max:5000']]);

        $changes = Audit::changes($item, ['notes' => $data['notes'] ?? null], Audit::labels('work_item'));
        $item->update(['notes' => $data['notes'] ?? null]);

        AuditLog::record('Catatan task diubah', "Task \"{$item->title}\": {$changes}.", $request->user());

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * Ambil `additional_pic_ids` keluar dari data yang divalidasi (bukan
     * kolom tabel `work_items`). Mengembalikan null kalau field tidak dikirim
     * sama sekali, supaya update lain (mis. dari script/test) tidak menghapus
     * PIC tambahan yang sudah ada.
     */
    private function pullAdditionalPicIds(array &$data): ?array
    {
        if (! array_key_exists('additional_pic_ids', $data)) {
            return null;
        }

        $ids = array_map('intval', $data['additional_pic_ids'] ?? []);
        unset($data['additional_pic_ids']);

        return $ids;
    }

    /**
     * Simpan PIC tambahan. Kalau ada PIC tambahan, catatan teks lama
     * (`additional_pic`, termasuk penanda "ALL TEAM") dikosongkan: task itu
     * sekarang punya PIC nyata, dan teks lama tidak boleh menyimpang darinya.
     */
    private function syncAdditionalPics(WorkItem $item, ?array $ids): void
    {
        if ($ids === null) {
            return;
        }

        $item->additionalPics()->sync($ids);

        if ($ids !== [] && $item->additional_pic !== null) {
            $item->update(['additional_pic' => null]);
        }
    }

    private function nextItemNo(?int $projectId, ?string $section): int
    {
        return WorkItem::query()
            ->where('project_id', $projectId)
            ->where('section', $section ?? '')
            ->max('item_no') + 1;
    }
}