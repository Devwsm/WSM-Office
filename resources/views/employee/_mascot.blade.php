{{--
    employee/_mascot.blade.php
    ---------------------------------------------------------------------
    Maskot di kartu Attendance (Home) dan pratinjau di Profile.

    - Kalau user mengunggah maskot sendiri (Profile -> Maskot Attendance):
    tampil gambar itu apa adanya.
    - Kalau belum: maskot bawaan WSM, sprite 5 pose yang berganti menurut
    jam WIB (Alpine `moodMascot`, lihat resources/js/attendance.js).

    Props: $user (pemilik maskot).
    ---------------------------------------------------------------------
--}}
@if ($user->hasMascot())
    <div class="flex flex-col items-center gap-1" style="min-width: 5.5rem">
        <img src="{{ $user->mascotUrl() }}" alt="Maskot {{ $user->name }}" class="mood-custom" loading="lazy">
    </div>
@else
    <div x-data="moodMascot({ sprite: {{ \Illuminate\Support\Js::from(asset('aset/wos-mood.webp')) }} })" class="flex flex-col items-center gap-1" style="min-width: 5.5rem">
        <div class="mood-figure" :style="figureStyle" role="img" :aria-label="alt"></div>
        <span class="mood-caption" x-text="caption">Fokus kerja</span>
    </div>
@endif
