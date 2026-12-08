<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Model WorkItem
 * ---------------------------------------------------------------------
 * Fase 9 — padanan "Item/Task" (`state.tasks`) di prototype v18, nempel
 * modul `work` (Work Control). `focus` ("HARI INI"/"BESOK"/"KELEWAT"/
 * dst) SENGAJA gak disimpan hasil hitungnya di kolom `focus` kalau
 * kosong — dihitung on-the-fly lewat `computedFocus()` dari `due_date`,
 * sama prinsip kayak status Attendance yang gak disimpan biar gak basi.
 * ---------------------------------------------------------------------
 */
#[Fillable([
    'project_id',
    'meeting_action_item_id',
    'section',
    'item_no',
    'title',
    'due_date',
    'focus',
    'pic_employee_id',
    'additional_pic',
    'progress',
    'priority',
    'notes',
    'link',
    'is_reminder',
    'created_by',
])]
class WorkItem extends Model
{
    public const SECTION_SUGGESTIONS = [
        'RELEASE DAY',
        'SCHEDULE PENTING',
        'COLLABORATORS',
        'CONTRACT',
        'BISNIS PROPOSAL',
        'BUDGETING',
        'SONG',
        'AUDIO',
        'DOCUMENTARY',
        'RELEASE PLAN',
        'PRESS CONFERENCE & LISTENING SESSION',
        'MARKETING',
        'LEGAL',
        'FINANCE',
        'OPERATIONS',
        'CREATIVE',
        'GENERAL AFFAIRS',
        'REMINDER / ADMIN',
        'OTHER',
    ];

    public const PROGRESS_OPTIONS = ['Pending', 'On Development', 'Follow Up', 'Confirmed', 'Done', 'Postpone'];

    public const PRIORITIES = ['Low', 'Medium', 'High'];

    /** PIC utama + maksimal 2 PIC tambahan (padanan "maksimal 3 PIC" di prototype). */
    public const MAX_ADDITIONAL_PICS = 2;

    /**
     * Kolom `section` NOT NULL, tapi form Task, sinkron action item MoM, dan
     * import boleh mengosongkannya (null) — tanpa ini insert gagal dengan
     * error 500. Section kosong disimpan sebagai string kosong.
     */
    protected function section(): Attribute
    {
        return Attribute::make(set: fn(?string $value) => $value ?? '');
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_reminder' => 'boolean',
        ];
    }

    /**
     * Item yang memakai section baru di sebuah project otomatis mendaftarkan
     * section itu ke `project_sections` (warna & urutan) — satu tempat untuk
     * semua jalur tulis: form task, import, action item MoM, reminder.
     */
    protected static function booted(): void
    {
        static::saved(function (self $item) {
            if ($item->wasRecentlyCreated || $item->wasChanged(['project_id', 'section'])) {
                ProjectSection::ensure($item->project_id, $item->section);
            }
        });
    }

    /**
     * Task yang melibatkan $userId sebagai PIC — PIC utama ATAU salah satu PIC
     * tambahan. Satu-satunya tempat definisi "task milik seseorang", dipakai
     * Home karyawan, kalender, Team Overview, dan filter PIC di board.
     */
    public function scopeForPic(Builder $query, int|array|Collection $userIds): Builder
    {
        $ids = collect(is_iterable($userIds) ? $userIds : [$userIds])->filter()->values()->all();

        return $query->where(function (Builder $w) use ($ids) {
            $w->whereIn('work_items.pic_employee_id', $ids)
                ->orWhereIn('work_items.id', DB::table('work_item_additional_pics')
                    ->whereIn('user_id', $ids)
                    ->select('work_item_id'));
        });
    }

    /**
     * Task yang boleh dilihat $user di kalender bersama karyawan: task
     * tanpa project, task di project yang terlihat olehnya (lihat
     * Project::scopeVisibleTo), atau task yang dia sendiri PIC-nya
     * (PIC utama, PIC tambahan, atau namanya tertulis di catatan teks
     * `additional_pic`). Dengan begitu pembatasan project tidak pernah
     * menyembunyikan task milik sendiri.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->seesAllWork()) {
            return $query;
        }

        $nameLike = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $user->name) . '%';

        return $query->where(function (Builder $w) use ($user, $nameLike) {
            $w->whereNull('project_id')
                ->orWhereIn('project_id', Project::query()->visibleTo($user)->select('projects.id'))
                ->orWhere(fn(Builder $own) => $own->forPic($user->id))
                ->orWhere('additional_pic', 'like', $nameLike);
        })->sectionVisibleTo($user);
    }

    /**
     * Task yang "berkaitan" dengan $user = dia PIC-nya (PIC utama atau PIC tambahan), sama
     * persis dengan aturan siapa yang boleh mengubah status/catatan (scopeForPic). Dipakai
     * Kalender Bersama untuk karyawan tanpa akses dashboard Work: yang terlihat = yang bisa
     * diperbarui. Nama yang hanya tertulis di catatan teks `additional_pic` tidak dihitung.
     * Section terbatas tetap berlaku (PIC selalu lolos, lihat scopeSectionVisibleTo).
     */
    public function scopeRelatedTo(Builder $query, User $user): Builder
    {
        return $query->forPic($user->id)->sectionVisibleTo($user);
    }

    /**
     * Task yang tampil di Kalender Bersama karyawan (/app/kalender-tim):
     * - punya akses dashboard Work (lihat/kelola) atau Owner/Developer: semua task yang
     *   boleh dilihatnya (aturan lama, lihat scopeVisibleTo);
     * - tanpa akses Work: hanya task yang berkaitan dengannya (scopeRelatedTo).
     */
    public function scopeSharedCalendarFor(Builder $query, User $user): Builder
    {
        if ($user->seesAllWork() || $user->canViewModule('work')) {
            return $query->visibleTo($user);
        }

        return $query->relatedTo($user);
    }

    /** Saring berdasarkan satu atau beberapa status progress (nilai di luar PROGRESS_OPTIONS diabaikan). */
    public function scopeWithProgress(Builder $query, array $statuses): Builder
    {
        $valid = array_values(array_intersect(self::PROGRESS_OPTIONS, $statuses));

        return $valid === [] ? $query : $query->whereIn('work_items.progress', $valid);
    }

    /** Normalisasi input filter status (?status[]=…) jadi daftar status yang valid & berurutan. */
    public static function normalizeStatusFilter(mixed $input): array
    {
        return array_values(array_intersect(self::PROGRESS_OPTIONS, array_map('strval', (array) $input)));
    }

    /**
     * Urutan "My Work Tracker": yang masih punya waktu (deadline hari ini atau ke depan) di atas,
     * lalu yang tanpa tanggal, lalu yang sudah lewat deadline (yang baru telat lebih atas
     * daripada yang sudah lama telat). Supaya task baru tidak tertimbun task lama yang telat.
     *
     * @param  Collection<int, WorkItem>  $items
     * @return Collection<int, WorkItem>
     */
    public static function sortForMyTracker(Collection $items): Collection
    {
        return $items->sortBy(function (WorkItem $w) {
            if ($w->isOverdue()) {
                return [2, -$w->due_date->timestamp, $w->id];
            }

            return $w->due_date ? [0, $w->due_date->timestamp, $w->id] : [1, 0, $w->id];
        })->values();
    }

    /**
     * Pembatasan section per orang (2026-10-03): item di section yang punya
     * daftar viewer hanya terlihat oleh viewer itu, Owner/Developer, dan PIC
     * item tersebut. Section tanpa viewer = terbuka (perilaku lama).
     */
    public function scopeSectionVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->seesAllWork()) {
            return $query;
        }

        return $query->where(function (Builder $w) use ($user) {
            $w->whereNotExists(function ($section) use ($user) {
                $section->select(DB::raw(1))
                    ->from('project_sections as ps')
                    ->whereColumn('ps.project_id', 'work_items.project_id')
                    ->whereColumn('ps.name', 'work_items.section')
                    ->whereExists(fn($v) => $v->select(DB::raw(1))->from('project_section_viewers as v')
                        ->whereColumn('v.project_section_id', 'ps.id'))
                    ->whereNotExists(fn($v) => $v->select(DB::raw(1))->from('project_section_viewers as v2')
                        ->whereColumn('v2.project_section_id', 'ps.id')
                        ->where('v2.user_id', $user->id));
            })
                // PIC di salah satu item section itu = otomatis viewer section tersebut.
                ->orWhereExists(function ($peer) use ($user) {
                    $peer->select(DB::raw(1))->from('work_items as peer')
                        ->whereColumn('peer.project_id', 'work_items.project_id')
                        ->whereColumn('peer.section', 'work_items.section')
                        ->where(function ($w) use ($user) {
                            $w->where('peer.pic_employee_id', $user->id)
                                ->orWhereExists(fn($x) => $x->select(DB::raw(1))->from('work_item_additional_pics as ap')
                                    ->whereColumn('ap.work_item_id', 'peer.id')
                                    ->where('ap.user_id', $user->id));
                        });
                })
                ->orWhere(fn(Builder $own) => $own->forPic($user->id));
        });
    }

    /** Boleh dibuka/diubah $user menurut visibility section? (1 sumber kebenaran: scopeSectionVisibleTo.) */
    public function isAccessibleTo(User $user): bool
    {
        return $user->seesAllWork()
            || static::query()->whereKey($this->getKey())->sectionVisibleTo($user)->exists();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function meetingActionItem(): BelongsTo
    {
        return $this->belongsTo(MeetingActionItem::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_employee_id');
    }

    /** PIC 2 & PIC 3 (relasi sungguhan ke user, beda dari teks bebas `additional_pic`). */
    public function additionalPics(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'work_item_additional_pics', 'work_item_id', 'user_id')
            ->withTimestamps()
            ->orderBy('work_item_additional_pics.id');
    }

    /**
     * Semua PIC berurutan: PIC utama dulu, lalu tambahan. Butuh relasi `pic`
     * & `additionalPics` sudah di-eager-load kalau dipakai di loop.
     *
     * @return Collection<int, User>
     */
    public function allPics(): Collection
    {
        return collect([$this->pic])->concat($this->additionalPics)->filter()->unique('id')->values();
    }

    public function hasPic(int $userId): bool
    {
        return $this->allPics()->contains('id', $userId);
    }

    /** Label PIC untuk tampilan ringkas, mis. "Ancha · Kanaya" (pola `trackerOwnerName()` prototype). */
    public function picLabel(string $fallback = 'Belum di-assign'): string
    {
        $names = $this->allPics()->pluck('name');

        return $names->isNotEmpty() ? $names->implode(' · ') : $fallback;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Padanan logic "Auto" focus di prototype (`calCategory`/focus
     * badge) — dipakai kalau kolom `focus` kosong. Item yang udah Done
     * SENGAJA dianggap "SELESAI" terlepas dari due date-nya.
     */
    public function computedFocus(): string
    {
        if ($this->focus) {
            return $this->focus;
        }

        if ($this->progress === 'Done') {
            return 'SELESAI';
        }

        if (! $this->due_date) {
            return 'NOT URGENT';
        }

        $today = Carbon::today();
        $due = $this->due_date->copy()->startOfDay();

        if ($due->lt($today)) {
            return 'KELEWAT';
        }
        if ($due->isSameDay($today)) {
            return 'HARI INI';
        }
        if ($due->isSameDay($today->copy()->addDay())) {
            return 'BESOK';
        }
        if ($due->isSameWeek($today)) {
            return 'MINGGU INI';
        }
        if ($due->isSameWeek($today->copy()->addWeek())) {
            return 'MINGGU DEPAN';
        }

        return 'AMAN';
    }

    public function isOverdue(): bool
    {
        return $this->progress !== 'Done'
            && $this->due_date
            && $this->due_date->copy()->startOfDay()->lt(Carbon::today());
    }
}