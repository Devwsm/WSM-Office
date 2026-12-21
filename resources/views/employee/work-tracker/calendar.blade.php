{{--
    employee/work-tracker/calendar.blade.php
    ---------------------------------------------------------------------
    "Shared Workload Calendar" — padanan renderEmployeeSharedCalendarV21
    di prototype v32/v18.

    REVISI TOTAL (2026-09-13) — versi sebelumnya (14-hari, list vertikal
    per hari) dibangun berdasarkan audit kode yang KELIRU (baca fungsi
    versi lama v9 yang udah ketimpa versi v21 di file yang sama, gampang
    ketuker karena banyak function senama). Dikonfirmasi LANGSUNG dari
    screenshot app prototype yang beneran jalan: versi final itu FULL
    MONTH GRID (Minggu-Sabtu, 6 baris), bukan list 14 hari. Dibangun
    ulang total di sini biar match:
    - Navigasi bulan (←/Today/→) lewat query string ?month=YYYY-MM
    - Filter Project & PIC (dropdown, submit GET biasa — bukan AJAX
        kayak prototype, konsisten sama pola multi-page WSM-Office)
    - "Weekly Rhythm" strip (fokus kerja Senin-Jumat) — hari/fokus
        hardcoded (lihat WorkTrackerController::WEEKLY_RHYTHM, belum ada
        UI buat Owner ubah), TAPI jam kerjanya (fix 2026-09-14, "belum
        pakai data asli") ambil dari OfficeSetting ASLI, bukan angka
        hardcoded terpisah
    - Task berwarna per-project (palet WSM, di-assign deterministik per
        project_id — BELUM ada kolom `color` asli di tabel projects) +
        legend warna di bawah. Task item sendiri (judul/PIC) SELALU dari
        WorkItem::query() beneran, bukan data contoh — kalau kelihatan
        kosong artinya emang belum ada WorkItem dengan due_date di bulan
        itu, bukan bug.

    Mobile (fix 2026-09-14, "belum responsif") — grid-nya sekarang
    NATIVE 7-kolom yang menyusut ngikutin lebar container App Mode
    (`max-w-140` ~560px), TANPA dipaksa scroll-horizontal seperti
    percobaan pertama. Rhythm ditampilkan sebagai titik warna kecil
    (bukan teks penuh) & task item dipendekin agresif + "+N" count di
    tiap sel biar tetap kebaca utuh tanpa geser. Weekly rhythm strip di
    atas grid TETAP horizontal-scroll (pola carousel kartu biasa, beda
    konteks dari grid tabel yang harus utuh kebaca sekali lihat).

    2026-12-08 — (1) Yang TIDAK punya akses dashboard Work hanya melihat task
    yang berkaitan dengannya (PIC); yang punya akses lihat/kelola melihat semua
    yang boleh dilihatnya (WorkItem::scopeSharedCalendarFor). (2) Filter status
    dengan tickbox di samping Project & PIC. (3) Di popup harian, task yang
    penontonnya sendiri PIC-nya bisa diperbarui status & catatannya langsung
    (endpoint My Work Tracker, kembali ke popup hari yang sama); task lain tetap
    hanya info. (4) Cuti tim (cuti tahunan/izin pribadi yang disetujui) tampil untuk
    semua karyawan: penanda 🌴 di grid dan kartu di popup harian beserta alasannya;
    filter PIC menyempitkan ke orang itu, filter Project/Status tidak memengaruhi cuti.
    Home menautkan tiap cuti ke sini lewat #hari-TANGGAL.
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Shared Calendar', 'navActive' => 'home', 'wide' => true])

@section('content')
    @php
        $prevMonth = $anchor->copy()->subMonthNoOverflow()->format('Y-m');
        $nextMonth = $anchor->copy()->addMonthNoOverflow()->format('Y-m');
        $todayMonth = now()->format('Y-m');
        // Filter yang ikut terbawa saat pindah bulan (status = daftar, array kosong ikut terbuang).
        $carry = array_filter(['project' => $projectFilter, 'pic' => $picFilter, 'status' => $statusFilter]);
    @endphp

    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="app-label">Shared Workload Calendar</p>
            <h1 class="app-page-title mt-1.5">{{ $anchor->translatedFormat('F Y') }}</h1>
            <p class="app-page-sub mt-1!">
                Kalender bersama dari deadline Work Tracker seluruh tim — bukan kalender pribadi.
            </p>
        </div>
        <a href="{{ route('employee.home') }}" class="app-iconbtn" aria-label="Tutup kalender"><x-icon name="x"
                class="h-4 w-4" /></a>
    </div>

    {{-- Navigasi bulan --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('employee.workTracker.calendar', ['month' => $prevMonth] + $carry) }}" class="app-iconbtn"
            aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
        <a href="{{ route('employee.workTracker.calendar', ['month' => $todayMonth] + $carry) }}"
            class="btn-wsm-white py-2! px-3.5! text-xs!">Today</a>
        <a href="{{ route('employee.workTracker.calendar', ['month' => $nextMonth] + $carry) }}" class="app-iconbtn"
            aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
        @if ($canManageWork)
            <a href="{{ route('dashboard.work.calendar', ['month' => $anchor->format('Y-m')]) }}"
                class="btn-wsm-white ml-auto py-2! px-3.5! text-xs!">Timeline Calendar →</a>
        @endif
    </div>

    {{-- Filter Project, PIC & Status — GET biasa (bukan AJAX kayak prototype). Project & PIC langsung
        terkirim saat dipilih; Status (tickbox) terkirim lewat tombol "Terapkan". --}}
    <form method="GET" class="app-card grid grid-cols-1 gap-3 sm:grid-cols-3">
        <input type="hidden" name="month" value="{{ $anchor->format('Y-m') }}">
        <div>
            <label class="mb-1.5 block text-[12px] font-bold text-muted">Project</label>
            <select name="project" onchange="this.form.submit()" class="input-wsm">
                <option value="">Semua Project</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected($projectFilter === $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1.5 block text-[12px] font-bold text-muted">PIC</label>
            <select name="pic" onchange="this.form.submit()" class="input-wsm">
                <option value="">Semua PIC</option>
                @foreach ($picOptions as $person)
                    <option value="{{ $person->id }}" @selected($picFilter === $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
        @include('partials.status-filter', [
            'statuses' => $statusFilter,
            'statusOptions' => $statusOptions,
            'clearUrl' => route(
                'employee.workTracker.calendar',
                array_filter([
                    'month' => $anchor->format('Y-m'),
                    'project' => $projectFilter,
                    'pic' => $picFilter,
                ])),
        ])
    </form>

    {{-- Weekly Rhythm strip — fokus kerja Senin-Jumat, hardcoded (lihat
        catatan WorkTrackerController::WEEKLY_RHYTHM) --}}
    <div class="mb-3.5 -mx-4 overflow-x-auto px-4 pb-1">
        <div class="flex gap-2" style="min-width:max-content">
            @foreach ($weeklyRhythm as $dow => $rhythm)
                <div
                    class="w-32 flex-none rounded-2xl border p-2.5 {{ now()->dayOfWeek === $dow ? 'border-ink bg-ink text-white' : 'border-line bg-paper' }}">
                    <strong class="block text-[11px] font-black">{{ $rhythm['day'] }}</strong>
                    <span
                        class="mt-1 block text-[10px] leading-tight {{ now()->dayOfWeek === $dow ? 'text-white/80' : 'text-muted' }}">{{ $rhythm['focus'] }}</span>
                    <small
                        class="mt-1 block text-[9px] {{ now()->dayOfWeek === $dow ? 'text-white/60' : 'text-muted' }}">{{ $rhythm['mode'] }}
                        · {{ $rhythm['hours'] }}</small>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Grid bulan penuh — REVISI (2026-09-14, fix "belum responsif").
        Sebelumnya dipaksa `min-width:700px` + scroll-horizontal, yang
        di App Mode (container `max-w-140` ~560px) BERARTI SELALU perlu
        geser horizontal buat lihat grid-nya, bahkan di layar desktop
        lebar sekalipun (container-nya tetap sempit sengaja, App Mode
        emang dibikin mobile-first). Sekarang grid-nya NATIVE 7-kolom
        yang nyusut sendiri ngikutin lebar container (gak ada
        min-width paksa) — sel jadi kecil di HP, tapi TETAP kebaca
        tanpa perlu geser: rhythm ditampilkan sebagai strip warna tipis
        (bukan blok teks penuh) & task item dipendekin agresif +
        "+N" count kalau kepanjangan. Weekly rhythm strip di atas
        TETAP scroll-horizontal (itu pola kartu carousel biasa, beda
        dari grid tabel yang harus utuh kebaca). --}}
    {{-- Popup harian: data dari controller, bukan fetch. Task milik sendiri (PIC) bisa diubah status &
        catatannya lewat form biasa; setelah simpan halaman kembali ke popup hari yang sama (#hari-TANGGAL). --}}
    <div x-data="{
        popup: null,
        popupKey: null,
        days: @js($dayPopups),
        statuses: @js($statusOptions),
        returnTo() { return location.pathname + location.search + '#hari-' + this.popupKey; },
        closePopup() {
            this.popup = null;
            if (location.hash.startsWith('#hari-')) {
                history.replaceState(null, '', location.pathname + location.search);
            }
        },
    }" x-init="const m = location.hash.match(/^#hari-(\d{4}-\d{2}-\d{2})$/);
    if (m && days[m[1]]) {
        const openDay = () => requestAnimationFrame(() => requestAnimationFrame(() => {
            popup = days[m[1]];
            popupKey = m[1];
        }));
        document.readyState === 'complete' ? openDay() : window.addEventListener('load', openDay, { once: true });
    }" @keydown.escape.window="closePopup()"
        @pageshow.window="if ($event.persisted) popup = null">
        <div class="grid grid-cols-7 gap-1 text-center">
            @foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $label)
                <div class="pb-1 text-[8px] font-black uppercase text-muted sm:text-[10px]">{{ $label }}</div>
            @endforeach
        </div>
        <div class="mb-3.5 grid grid-cols-7 gap-1">
            @foreach ($weeks as $week)
                @foreach ($week as $cell)
                    <button type="button"
                        @click="popup = days['{{ $cell['key'] }}'] ?? null; popupKey = '{{ $cell['key'] }}'"
                        aria-label="Lihat agenda {{ $cell['date']->translatedFormat('j F Y') }}"
                        class="block min-h-16 w-full cursor-pointer overflow-hidden rounded-lg border p-1 text-left sm:min-h-24 sm:rounded-xl sm:p-1.5 {{ $cell['outside'] ? 'border-line/60 bg-(--app-soft) opacity-40' : ($cell['isToday'] ? 'border-ink ring-2 ring-ink/10 bg-paper' : 'border-line bg-paper') }}">
                        <div class="flex items-center justify-between gap-0.5">
                            <span class="text-[9px] font-black sm:text-[11px]">{{ $cell['date']->day }}</span>
                            @if ($cell['rhythm'])
                                <span
                                    class="h-1.5 w-1.5 flex-none rounded-full {{ $cell['rhythm']['mode'] === 'WFH' ? 'bg-brand-blue' : 'bg-[#a39c8f]' }}"
                                    title="{{ $cell['rhythm']['focus'] }} · {{ $cell['rhythm']['mode'] }} · {{ $cell['rhythm']['hours'] }}"></span>
                            @endif
                        </div>
                        <div class="mt-0.5 grid gap-0.5 sm:mt-1">
                            {{-- Cuti tim: satu penanda ringkas (nama kalau satu orang, jumlah kalau lebih). --}}
                            @if ($cell['leaves']->isNotEmpty())
                                @php
                                    // Satu jenis cuti di hari itu: penanda memakai warna jenisnya; campuran: kuning netral.
                                    $leaveTone =
                                        $cell['leaves']->pluck('type')->unique()->count() === 1
                                            ? $cell['leaves']->first()
                                            : null;
                                @endphp
                                <div class="truncate rounded border border-dashed px-1 py-0.5 text-[6.5px] font-bold leading-tight sm:text-[8px]"
                                    style="background:{{ $leaveTone['type_bg'] ?? '#fff5cc' }};border-color:{{ $leaveTone['type_line'] ?? '#d9b43f' }};color:{{ $leaveTone['type_fg'] ?? '#6b4a00' }}"
                                    title="Cuti: {{ $cell['leaves']->map(fn($l) => $l['name'] . ' (' . $l['type'] . ')')->implode(', ') }}">
                                    🌴
                                    {{ $cell['leaves']->count() === 1 ? \Illuminate\Support\Str::before($cell['leaves']->first()['name'], ' ') : $cell['leaves']->count() . ' cuti' }}
                                </div>
                            @endif
                            @foreach ($cell['items']->take(2) as $item)
                                <div class="truncate rounded px-1 py-0.5 text-[6.5px] font-bold leading-tight sm:text-[8px]"
                                    style="background:{{ $item['color'] }};color:{{ $item['text'] }}"
                                    title="{{ $item['title'] }}{{ $item['pic'] ? ' · ' . $item['pic'] : '' }}">
                                    {{ $item['title'] }}
                                </div>
                            @endforeach
                            @if ($cell['items']->count() > 2)
                                <span
                                    class="text-[6.5px] text-muted sm:text-[8px]">+{{ $cell['items']->count() - 2 }}</span>
                            @endif
                        </div>
                    </button>
                @endforeach
            @endforeach
        </div>

        {{-- Popup agenda harian: info, ditambah form status & catatan untuk task milik sendiri. --}}
        {{-- Dipindah ke <body> supaya overlay menutupi layar penuh, bukan hanya grid kalender. --}}
        <template x-teleport="body">
            <div x-show="popup" x-cloak role="dialog" aria-modal="true" aria-label="Agenda harian"
                class="app-sheet-backdrop fixed inset-0 z-50" x-transition.opacity.duration.200ms>
                <div @click.outside="closePopup()" class="app-sheet is-md">
                    <span class="app-sheet-grip" aria-hidden="true"></span>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-muted">Agenda Harian</p>
                            <h3 class="app-sheet-title" x-text="popup ? popup.label : ''"></h3>
                        </div>
                        <button type="button" @click="closePopup()" aria-label="Tutup" class="app-iconbtn">×</button>
                    </div>
                    <template x-if="popup && popup.rhythm">
                        <p class="mt-3 rounded-xl bg-(--app-soft) px-3 py-2 text-[12px] font-bold">
                            <span x-text="popup.rhythm.focus"></span>
                            <span class="text-muted"> · <span x-text="popup.rhythm.mode"></span> · <span
                                    x-text="popup.rhythm.hours"></span></span>
                        </p>
                    </template>
                    <div class="mt-3 grid gap-2">
                        {{-- Cuti tim hari itu: popup info, lengkap dengan alasannya (hanya cuti tahunan/izin pribadi yang disetujui). --}}
                        <template x-for="(lv, li) in (popup ? popup.leaves : [])" :key="'cuti' + li">
                            <div class="rounded-2xl border border-dashed px-3 py-2.5 text-ink"
                                :style="'background:' + lv.type_bg + ';border-color:' + lv.type_line">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-[12px]" aria-hidden="true">🌴</span>
                                    <strong class="text-[12px] font-black" x-text="lv.name"></strong>
                                    <span x-show="lv.mine"
                                        class="rounded-full bg-ink px-1.5 py-0.5 text-[9px] font-extrabold text-white">Kamu</span>
                                    {{-- Badge jenis cuti: hijau = Cuti Tahunan, ungu = Izin Pribadi. --}}
                                    <span class="rounded-full px-2 py-0.5 text-[9px] font-extrabold text-white"
                                        :style="'background:' + lv.type_fg" x-text="lv.type"></span>
                                </span>
                                <span class="mt-0.5 block text-[10px] font-bold opacity-80" x-text="lv.range"></span>
                                <span class="mt-1.5 block rounded-xl bg-white/70 px-2.5 py-1.5 text-[11px] leading-snug"
                                    x-show="lv.reason">
                                    <span class="block text-[9px] font-extrabold uppercase text-muted">Alasan</span>
                                    <span x-text="lv.reason"></span>
                                </span>
                            </div>
                        </template>
                        <template x-if="popup && popup.items.length === 0 && popup.leaves.length === 0">
                            <p class="rounded-xl bg-paper px-3 py-4 text-center text-[12px] text-muted">Tidak ada item di
                                tanggal ini.</p>
                        </template>
                        <template x-for="(it, i) in (popup ? popup.items : [])" :key="i">
                            <div class="rounded-2xl border-l-4 border-black/20 px-3 py-2.5"
                                :style="`background:${it.color};color:${it.text};${it.done ? 'opacity:.65' : ''}`">
                                <span class="block text-[12px] font-black leading-snug" x-text="it.title"></span>
                                <span class="mt-0.5 block text-[10px] font-bold opacity-80"
                                    x-text="[it.project, it.section].filter(Boolean).join(' · ')"></span>
                                <span class="mt-0.5 block text-[10px] font-bold opacity-80"
                                    x-text="[it.pic ? 'PIC: ' + it.pic : null, it.progress, it.priority, it.focus].filter(Boolean).join(' · ')"></span>
                                {{-- Hanya muncul untuk PIC task ini (server hanya mengirim alamat simpan ke PIC). --}}
                                <template x-if="it.mine">
                                    <div class="mt-2.5 grid gap-2 rounded-xl bg-paper p-2.5 text-ink">
                                        <form method="POST" :action="it.progress_url">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="return_to" :value="returnTo()">
                                            <label
                                                class="mb-1 block text-[9px] font-extrabold uppercase text-muted">Status</label>
                                            <select name="progress" class="input-wsm py-1.5! text-xs"
                                                onchange="this.form.submit()">
                                                <template x-for="opt in statuses" :key="opt">
                                                    <option :value="opt" :selected="opt === it.progress"
                                                        x-text="opt"></option>
                                                </template>
                                            </select>
                                        </form>
                                        <form method="POST" :action="it.note_url" class="grid gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="return_to" :value="returnTo()">
                                            <label
                                                class="block text-[9px] font-extrabold uppercase text-muted">Catatan</label>
                                            <textarea name="notes" rows="2" maxlength="2000" :value="it.notes ?? ''"
                                                placeholder="Tulis perkembangan atau kendala singkat..." class="input-wsm text-xs"></textarea>
                                            <button type="submit"
                                                class="btn-wsm-black justify-self-end py-1.5! px-3.5! text-xs!">Simpan
                                                Catatan</button>
                                        </form>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Legend warna project --}}
    @if ($projects->isNotEmpty())
        <div class="flex flex-wrap gap-x-3.5 gap-y-1.5">
            @foreach ($projects as $project)
                <span class="flex items-center gap-1.5 text-[10px] text-muted">
                    <i class="inline-block h-2 w-2 rounded-full"
                        style="background:{{ $projectColor($project->id) }}"></i>
                    {{ $project->name }}
                </span>
            @endforeach
        </div>
    @endif
@endsection
