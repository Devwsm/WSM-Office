{{--
    employee/_today-rhythm.blade.php
    ---------------------------------------------------------------------
    Kartu "Today's Work Rhythm" (padanan todayRhythmCard di prototype),
    App Mode v3: kartu lemon bergaris navy, fokus hari ini besar, pill
    mode kerja, dan tombol panah ke Kalender Bersama.
    Pola OfficeSetting::weeklyRhythm() (1=Senin..5=Jumat). Akhir pekan
    tidak punya baris rhythm -> kartu disembunyikan total.
    ---------------------------------------------------------------------
--}}
@php
    $todayRhythm = \App\Models\OfficeSetting::current()->weeklyRhythm()[now()->dayOfWeek] ?? null;
@endphp

@if ($todayRhythm)
    <section class="app-card is-lemon app-deco {{ $class ?? '' }}">
        <div class="app-card-head mb-3!">
            <h2 class="app-card-title">Today's Work Rhythm</h2>
            <a href="{{ route('employee.workTracker.calendar') }}" class="app-arrowbtn" aria-label="Buka kalender tim">
                <x-icon name="arrow-up-right" class="h-4 w-4" />
            </a>
        </div>
        <p class="text-[1.55rem] font-extrabold leading-tight tracking-tight">{{ $todayRhythm['focus'] }}</p>
        <p class="mt-1 text-[13px] font-semibold opacity-75">{{ $todayRhythm['hours'] }}</p>
        <span class="app-pill is-white mt-4"><span class="app-dot is-live"></span>{{ $todayRhythm['mode'] }}</span>
    </section>
@endif
