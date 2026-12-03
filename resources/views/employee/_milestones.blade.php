{{--
    employee/_milestones.blade.php
    ---------------------------------------------------------------------
    App Mode quick win (2026-09-09, dari audit ronde 4 di README) —
    padanan `employeeCelebrationMarkup(emp)` di prototype: Lama Bekerja,
    Birthday, dan Work Anniversary. Sengaja TIDAK dioper dari
    HomeController — sama pola kayak job_title/divisi (Fase 8), manggil
    `auth()->user()` langsung karena semua datanya (`birth_date`,
    `join_date`) sudah ada di kolom User, gak butuh query tambahan.

    Kalau `birth_date`/`join_date` belum diisi Owner di Master Karyawan,
    kartu yang bersangkutan nampilin pesan "belum diset" (bukan
    disembunyikan total) — sama seperti prototype (`b.configured` /
    `a.configured` false).
    ---------------------------------------------------------------------
--}}
@php
    $me = auth()->user();
    $birthday = $me->nextBirthdayOccurrence();
    $anniversary = $me->nextWorkAnniversaryOccurrence();
    $serviceLabel = $me->serviceDurationLabel();
@endphp

<div class="app-card">
    <p class="app-label mb-4" style="--dot:var(--color-brand-yellow)">Milestones</p>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        {{-- Lama Bekerja --}}
        <div class="app-tile flex items-center gap-3 sm:block" style="background:#e9efff">
            <span class="app-icon-bubble"><x-icon name="clock" class="h-4.5 w-4.5" /></span>
            <p class="text-[13px] font-black leading-tight sm:mt-3">
                {{ $serviceLabel ?? 'Lama Bekerja' }}
            </p>
            <p class="mt-0.5 text-[10px] font-medium text-[#6f6a61]">
                @if ($serviceLabel)
                    Sejak {{ $me->join_date->translatedFormat('d F Y') }}
                @else
                    Join date belum diset oleh Owner
                @endif
            </p>
        </div>

        {{-- Birthday --}}
        <div class="app-tile flex items-center gap-3 sm:block" style="background:#fff1cc">
            <span class="app-icon-bubble">🎂</span>
            <p class="text-[13px] font-black leading-tight sm:mt-3">
                {{ $birthday ? $birthday['date']->translatedFormat('d F') : 'Birthday' }}
            </p>
            <p class="mt-0.5 text-[10px] font-medium text-[#6f6a61]">
                @if ($birthday)
                    {{ $birthday['days'] === 0 ? 'Hari ini! 🎉' : $birthday['days'] . ' hari lagi' }} · ulang tahun
                    pribadi
                @else
                    Birth date belum diset oleh Owner
                @endif
            </p>
        </div>

        {{-- Work Anniversary --}}
        <div class="app-tile flex items-center gap-3 sm:block" style="background:#e9f7d3">
            <span class="app-icon-bubble"><x-icon name="star" class="h-4.5 w-4.5" /></span>
            <p class="text-[13px] font-black leading-tight sm:mt-3">
                @if ($anniversary)
                    {{ $anniversary['years'] }} Tahun
                @else
                    Work Anniversary
                @endif
            </p>
            <p class="mt-0.5 text-[10px] font-medium text-[#6f6a61]">
                @if ($anniversary)
                    {{ $anniversary['date']->translatedFormat('d F') }} ·
                    {{ $anniversary['days'] === 0 ? 'hari ini' : $anniversary['days'] . ' hari lagi' }}
                @else
                    Join date belum diset
                @endif
            </p>
        </div>
    </div>
</div>
