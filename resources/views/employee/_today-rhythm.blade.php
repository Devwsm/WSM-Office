{{--
    employee/_today-rhythm.blade.php
    ---------------------------------------------------------------------
    Polish (2026-09-28, dari audit tampilan absensi vs prototype v32) —
    padanan `todayRhythmCard()` di prototype (dipanggil dari
    employeeCelebrationMarkup, tapi tampil PALING ATAS sebelum
    Milestones — screenshot user konfirmasi ini). Sebelumnya kartu ini
    TIDAK ADA sama sekali di Home; weekly rhythm cuma dipakai di
    Timeline Calendar & CEO Dashboard.

    Dipakai persis pola OfficeSetting::weeklyRhythm() yang sudah ada
    (key 1=Senin..5=Jumat, sama seperti Carbon::dayOfWeek). Weekend
    (Sabtu/Minggu) tidak punya baris rhythm -> kartu disembunyikan
    total, sama seperti prototype (`if(!x)return''`).
--}}
@php
    $todayRhythm = \App\Models\OfficeSetting::current()->weeklyRhythm()[now()->dayOfWeek] ?? null;
@endphp

@if ($todayRhythm)
    <div class="app-deco flex items-center justify-between gap-3 rounded-wsm-lg bg-ink p-5 text-white">
        <div class="min-w-0">
            <span
                class="inline-flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.09em] text-white/60"><i
                    class="h-1.5 w-1.5 animate-pulse rounded-full bg-brand-lime"></i>Today's Work Rhythm</span>
            <p class="mt-2 truncate text-xl font-black leading-tight tracking-tight">{{ $todayRhythm['focus'] }}</p>
            <p class="mt-1 text-[11px] font-semibold text-white/65">{{ $todayRhythm['mode'] }} ·
                {{ $todayRhythm['hours'] }}</p>
        </div>
        <a href="{{ route('employee.workTracker.calendar') }}"
            class="grid h-10 w-10 flex-none place-items-center rounded-full bg-white/12 text-base transition hover:bg-white/20"
            aria-label="Buka kalender tim"><x-icon name="arrow-up-right" class="h-4 w-4" /></a>
    </div>
@endif
