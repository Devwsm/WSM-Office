<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\WorkItem;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * MyWorkItemController (App Mode)
 * ---------------------------------------------------------------------
 * 2026-10-11 — karyawan mengubah STATUS dan CATATAN task miliknya sendiri
 * dari kartu "My Work Tracker" di Home, tanpa perlu akses dashboard Work.
 * Padanan dropdown status + tombol "Update Note" di `taskCardMarkupV9`
 * (employeeModeView) prototype.
 *
 * Aturan:
 * - Hanya PIC task itu (PIC utama atau PIC 2/3) yang boleh. Definisi
 *   "task milik seseorang" tetap satu tempat: `WorkItem::scopeForPic()`.
 * - Hanya dua kolom yang bisa diubah: `progress` dan `notes`. Judul,
 *   tanggal, PIC, project, dan section tetap lewat dashboard Work.
 * - Setiap perubahan masuk Audit Log, sama seperti perubahan dari dashboard.
 * - Setelah menyimpan, halaman kembali ke bagian My Work Tracker di Home,
 *   atau ke halaman asal kalau form mengirim `return_to` (halaman My Work
 *   Tracker, Kalender Bersama, Work Tracker/Timeline Calendar dashboard).
 *   Task berstatus Done pindah ke daftar "selesai" dan bisa dibuka lagi
 *   dengan mengubah statusnya dari daftar itu.
 *
 * 2026-12-08 — halaman penuh "My Work Tracker" (`index()`): Home hanya
 * memuat 8 task teratas, daftar lengkap (aktif + selesai, dengan cari dan
 * filter status) ada di sini. Isi halaman menurut akses dashboard Work:
 * - tanpa akses: hanya task yang berhubungan dengannya (dia PIC-nya);
 * - akses "lihat": task miliknya, plus pilihan "Semua task" untuk melihat
 *   seluruh task tim seperti di dashboard Work (hanya dilihat);
 * - akses "kelola" (termasuk Owner/Developer): task miliknya + tombol ke
 *   dashboard Work Control, tempat mereka mengelola semuanya.
 * Aturan ubah status/catatan TIDAK berubah dan sama untuk semua level:
 * hanya PIC task itu. Dashboard Work Control sendiri tidak diubah.
 * ---------------------------------------------------------------------
 */
class MyWorkItemController extends Controller
{
    /** Jumlah kartu task per halaman di halaman My Work Tracker lengkap. */
    private const PER_PAGE = 30;

    /** Halaman lengkap My Work Tracker: semua task milik sendiri. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'selesai' ? 'selesai' : 'aktif';
        $search = trim((string) $request->query('q', ''));
        // Status "Done" bukan pilihan filter: yang selesai punya tab sendiri.
        $statuses = array_values(array_diff(WorkItem::normalizeStatusFilter($request->query('status')), ['Done']));

        // Level akses dashboard Work: kelola (termasuk Owner/Developer) / lihat saja / tanpa akses.
        $canManageWork = $user->seesAllWork() || $user->canManageModule('work');
        $canViewAll = ! $canManageWork && $user->canViewModule('work');
        // "Semua task" hanya ada untuk akses lihat; yang lain selalu "Task saya".
        $scope = $canViewAll && $request->query('scope') === 'semua' ? 'semua' : 'saya';

        $mine = WorkItem::query()
            ->when(
                $scope === 'semua',
                // Sama dengan dashboard Work: semua task kecuali section terbatas yang bukan haknya.
                fn($q) => $q->sectionVisibleTo($user),
                fn($q) => $q->forPic($user->id),
            )
            ->with(['project', 'pic', 'additionalPics'])
            ->get();

        $open = $mine->where('progress', '!=', 'Done');
        $done = $mine->where('progress', '=', 'Done');
        $overdueCount = $open->filter(fn(WorkItem $w) => $w->isOverdue())->count();

        $matches = function (WorkItem $w) use ($search): bool {
            if ($search === '') {
                return true;
            }

            return collect([$w->title, $w->notes, $w->section, $w->project?->name, $w->picLabel('')])
                ->contains(fn($text) => $text !== null && mb_stripos((string) $text, $search) !== false);
        };

        if ($tab === 'selesai') {
            $items = $done->filter($matches)
                ->sortByDesc(fn(WorkItem $w) => $w->updated_at?->timestamp ?? 0)
                ->values();
        } else {
            $items = WorkItem::sortForMyTracker(
                $open->filter($matches)
                    ->when($statuses !== [], fn($c) => $c->whereIn('progress', $statuses))
            );
        }

        // Daftar panjang (mis. "Semua task" + tab Selesai) dipecah per halaman supaya tetap ringan.
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = new LengthAwarePaginator(
            $items->forPage($page, self::PER_PAGE)->values(),
            $items->count(),
            self::PER_PAGE,
            $page,
            ['path' => route('employee.myWork.index'), 'query' => $request->query()],
        );

        return view('employee.my-work-tracker.index', [
            'items' => $items,
            'scope' => $scope,
            'canViewAll' => $canViewAll,
            'canManageWork' => $canManageWork,
            'tab' => $tab,
            'search' => $search,
            'statuses' => $statuses,
            'statusOptions' => array_values(array_diff(WorkItem::PROGRESS_OPTIONS, ['Done'])),
            'openCount' => $open->count(),
            'doneCount' => $done->count(),
            'overdueCount' => $overdueCount,
            'returnTo' => '/' . ltrim($request->getRequestUri(), '/'),
        ]);
    }

    public function updateProgress(Request $request, WorkItem $item): RedirectResponse
    {
        $this->authorizePic($item);

        $data = $request->validate([
            'progress' => ['required', Rule::in(WorkItem::PROGRESS_OPTIONS)],
        ]);

        if ($item->progress === $data['progress']) {
            return $this->backToTracker($request);
        }

        $changes = Audit::changes($item, $data, Audit::labels('work_item'));
        $item->update($data);

        AuditLog::record('Progress task diubah (oleh PIC)', "Task \"{$item->title}\": {$changes}.", $request->user());

        $message = $data['progress'] === 'Done'
            ? 'Task ditandai selesai. Kalau salah, buka daftar "selesai" lalu ubah statusnya.'
            : 'Status task diperbarui.';

        return $this->backToTracker($request)->with('status', $message);
    }

    public function updateNote(Request $request, WorkItem $item): RedirectResponse
    {
        $this->authorizePic($item);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $notes = trim((string) ($validated['notes'] ?? ''));
        $data = ['notes' => $notes === '' ? null : $notes];

        if ($item->notes === $data['notes']) {
            return $this->backToTracker($request);
        }

        $changes = Audit::changes($item, $data, Audit::labels('work_item'));
        $item->update($data);

        AuditLog::record('Catatan task diubah (oleh PIC)', "Task \"{$item->title}\": {$changes}.", $request->user());

        return $this->backToTracker($request)->with('status', 'Catatan task disimpan.');
    }

    /** Hanya PIC task itu (utama atau tambahan) yang boleh mengubahnya. */
    private function authorizePic(WorkItem $item): void
    {
        $isPic = WorkItem::query()
            ->forPic((int) Auth::id())
            ->whereKey($item->getKey())
            ->exists();

        abort_unless($isPic, 403, 'Task ini bukan tugas kamu.');
    }

    /**
     * Kembali ke halaman asal bila `return_to` berupa alamat internal (diawali satu "/",
     * tanpa "//" atau "\\" yang bisa dibaca sebagai alamat luar); selain itu ke Home.
     */
    private function backToTracker(Request $request): RedirectResponse
    {
        $back = (string) $request->input('return_to', '');

        if (
            $back !== ''
            && strlen($back) <= 500
            && preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1f]*$#', $back) === 1
        ) {
            return redirect()->to($back);
        }

        return redirect()->to(route('employee.home') . '#my-work-tracker');
    }
}