{{--
    employee/_leave-calendar.blade.php
    ---------------------------------------------------------------------
    Kalender mini cuti (padanan "Leave Calendar" demo Candy Bento), di dalam
    kartu Leave & Time Off. Menandai tanggal cuti tim (cuti tahunan &
    izin pribadi yang disetujui) dan cuti milik sendiri; ketuk tanggal ->
    Kalender Bersama di tanggal itu. Data $leaveDays dari HomeController
    (TeamLeaves::byDate): tanggal => { n, mine, names }. Jendela data =
    bulan ini sampai akhir bulan ke-3 (sama dengan daftar Jadwal Cuti).
    Libur nasional belum ada sumber datanya, jadi belum ditandai.
    Logic: resources/js/mini-calendar.js (Alpine `leaveMiniCal`).
    ---------------------------------------------------------------------
--}}
@php
    $calMin = now()->format('Y-m');
    $calMax = now()->addMonths(\App\Support\TeamLeaves::MONTHS_AHEAD)->format('Y-m');
@endphp
<div class="app-minical mt-4" x-data="leaveMiniCal({
    days: {{ \Illuminate\Support\Js::from($leaveDays ?? []) }},
    today: {{ \Illuminate\Support\Js::from(now()->toDateString()) }},
    url: {{ \Illuminate\Support\Js::from(route('employee.workTracker.calendar')) }},
    min: {{ \Illuminate\Support\Js::from($calMin) }},
    max: {{ \Illuminate\Support\Js::from($calMax) }},
})">
    <div class="mb-2 flex items-center justify-between gap-2">
        <p class="text-[13px] font-extrabold">Leave Calendar</p>
        <div class="flex items-center gap-1">
            <button type="button" @click="shift(-1)" :disabled="!canPrev" aria-label="Bulan sebelumnya"
                class="app-iconbtn h-8! w-8! disabled:opacity-35"><x-icon name="chevron-left"
                    class="h-3.5 w-3.5" /></button>
            <span class="min-w-30 text-center text-[12.5px] font-extrabold capitalize" x-text="label"></span>
            <button type="button" @click="shift(1)" :disabled="!canNext" aria-label="Bulan berikutnya"
                class="app-iconbtn h-8! w-8! disabled:opacity-35"><x-icon name="chevron-right"
                    class="h-3.5 w-3.5" /></button>
        </div>
    </div>
    <div class="app-minical-grid" role="grid">
        <template x-for="(w, i) in dow" :key="'w' + i">
            <span class="app-minical-dow" x-text="w"></span>
        </template>
        <template x-for="(c, i) in cells" :key="key + '-' + i">
            <a :href="href(c)" class="app-minical-day" :class="classes(c)"
                :title="c && c.leave ? c.leave.names : null" x-text="c ? c.d : ''"></a>
        </template>
    </div>
    <div class="app-minical-legend">
        <span><i style="background: var(--color-brand-lime)"></i>Cuti tim</span>
        <span><i style="background: var(--color-ink)"></i>Cuti kamu</span>
        <span><i style="background: var(--color-brand-yellow)"></i>Hari ini</span>
    </div>
</div>
