{{--
    employee/_work-tracker.blade.php
    ---------------------------------------------------------------------
    Fase 9 (2026-09-09) — "My Work Tracker", padanan
    `employeeTasksMarkup()` versi PALING AKHIR di prototype (baris
    ~1857 WOS_2_0_STANDALONE_v32.html). Embedded langsung di Home, sama
    pola Milestones/My KPI/Team Moments — data (`$openWorkItems`,
    `$doneWorkItemsCount`) dihitung di HomeController, bukan di sini.

    KOREKSI (lihat README): versi final ini TIDAK punya filter Project/
    Category/Progress — audit sebelumnya salah ambil dari versi v12
    yang sudah digantikan. Yang ada cuma daftar item open (max 8) +
    tombol "Shared Calendar" (WorkTrackerController::calendar()).

    Section ini TIDAK disembunyikan walau `$openWorkItems` kosong (beda
    dari Team Moments) — prototype tetap nampilin section + pesan
    "Tidak ada item aktif" (lihat `taskCardMarkup` fallback), karena "My
    Work Tracker" adalah bagian tetap dari Home App Mode, bukan
    notifikasi kondisional kayak Team Moments.
    ---------------------------------------------------------------------
--}}
<div id="my-work-tracker" class="employee-section scroll-mt-4">
    <div class="employee-section-head mb-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-black tracking-tight">My Work Tracker</h2>
            <span class="mt-0.5 block text-[11px] font-semibold text-muted">
                {{ $openWorkItems->count() }} open · {{ $doneWorkItemsCount }} done
            </span>
        </div>
        <a href="{{ route('employee.workTracker.calendar') }}"
            class="flex-none rounded-full border border-line bg-white px-3.5 py-2.5 text-[11px] font-extrabold text-ink shadow-[0_8px_18px_-14px_rgba(16,16,16,0.4)] transition hover:bg-cream">
            <x-icon name="calendar" class="mr-1 inline-block h-3.5 w-3.5 align-[-2px]" /> Shared Calendar
        </a>
    </div>

    <div class="grid gap-3">
        @forelse ($openWorkItems->take(8) as $item)
            @include('employee._work-item-card', ['item' => $item])
        @empty
            <div class="app-card text-center text-xs text-muted">
                Tidak ada item aktif.
            </div>
        @endforelse
    </div>

    {{-- 2026-12-08 — Home cuma memuat 8 task teratas; semuanya (aktif + selesai, cari, filter status)
        ada di halaman My Work Tracker. Tombolnya selalu ada selama ada task, supaya jalurnya jelas. --}}
    @if ($openWorkItems->isNotEmpty() || $doneWorkItemsCount > 0)
        <a href="{{ route('employee.myWork.index') }}"
            class="mt-3 flex items-center justify-between gap-3 rounded-3xl border border-line bg-white px-4 py-3.5 text-[12px] font-extrabold text-ink shadow-[0_8px_18px_-14px_rgba(16,16,16,0.4)] transition hover:bg-cream">
            <span>
                @if ($openWorkItems->count() > 8)
                    Lihat semua task ({{ $openWorkItems->count() - 8 }} lagi belum tampil)
                @else
                    Buka halaman My Work Tracker
                @endif
                @if (($overdueWorkItemsCount ?? 0) > 0)
                    <span class="ml-1 font-semibold text-muted">· {{ $overdueWorkItemsCount }} lewat deadline</span>
                @endif
            </span>
            <span aria-hidden="true">→</span>
        </a>
    @endif

    {{-- 2026-10-11 — riwayat task selesai. Ubah statusnya untuk membuka kembali
        task yang tidak sengaja ditandai Done. --}}
    @if (($doneWorkItems ?? collect())->isNotEmpty())
        <details class="mt-3 rounded-3xl border border-line bg-white/60 p-3.5">
            <summary class="cursor-pointer text-[11px] font-extrabold text-muted">
                Lihat item selesai ({{ $doneWorkItems->count() }} terbaru dari {{ $doneWorkItemsCount }})
            </summary>
            <p class="mb-2 mt-2 text-[10px] text-muted">Salah tandai selesai? Ubah statusnya untuk membuka kembali.</p>
            <div class="grid gap-3">
                @foreach ($doneWorkItems as $item)
                    @include('employee._work-item-card', ['item' => $item])
                @endforeach
            </div>
        </details>
    @endif
</div>
