{{--
    employee/_mascot.blade.php
    ---------------------------------------------------------------------
    Maskot di kartu Attendance (Home). Ada 5 mood yang berganti menurut jam
    WIB (Alpine `moodMascot`, lihat resources/js/attendance.js). Tiap mood
    memakai gambar buatan sendiri kalau ada (Profile -> Maskot Attendance),
    kalau tidak memakai bingkai bawaan dari sprite WSM.

    Props: $user (pemilik maskot).
    ---------------------------------------------------------------------
--}}
<div x-data="moodMascot({ sprite: {{ \Illuminate\Support\Js::from(asset('aset/wos-mood.webp')) }}, moods: {{ \Illuminate\Support\Js::from($user->mascotConfig()) }} })" class="mood-wrap flex flex-col items-center gap-1.5">
    <div class="mood-stage">
        <img x-show="customUrl" x-cloak :src="customUrl" :alt="alt" class="mood-custom mood-custom-img"
            decoding="async">
        <div x-show="!customUrl" class="mood-figure" :style="figureStyle" role="img" :aria-label="alt"></div>
    </div>
    <span class="mood-caption" x-text="caption">Fokus kerja</span>
</div>
