{{--
    employee/_metrics.blade.php
    ---------------------------------------------------------------------
    2 tile kecil di kartu absen (padanan metric-grid prototype): Working
    Hours Today (hijau mint, berdetak tiap detik selama ada sesi terbuka
    lewat `workingHoursToday` di attendance.js) dan This Month (biru, hari
    hadir bulan ini). Variabel dari HomeController: $workedMinutesToday,
    $workedMinutesTodayBase, $openSessionClockInAt, $sessions,
    $daysPresentThisMonth.
    ---------------------------------------------------------------------
--}}
<div class="app-tile is-mint app-metric" x-data="workingHoursToday({
    baseMinutes: {{ \Illuminate\Support\Js::from($workedMinutesTodayBase) }},
    openClockInAt: {{ \Illuminate\Support\Js::from($openSessionClockInAt) }},
})">
    <p class="app-metric-label">Working hours</p>
    <p class="app-metric-value"><span x-text="hoursLabel">{{ number_format($workedMinutesToday / 60, 1) }}</span><span
            class="text-base font-bold tracking-normal">h</span></p>
    <p class="app-metric-note">{{ $sessions->count() }} session today</p>
</div>
<div class="app-tile is-blue app-metric">
    <p class="app-metric-label">This month</p>
    <p class="app-metric-value">{{ str_pad((string) $daysPresentThisMonth, 2, '0', STR_PAD_LEFT) }}</p>
    <p class="app-metric-note">Hari hadir</p>
</div>
