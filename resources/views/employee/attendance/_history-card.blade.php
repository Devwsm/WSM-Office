{{--
    employee/attendance/_history-card.blade.php
    ---------------------------------------------------------------------
    Partial 1 baris riwayat absen (1 sesi), dipakai di halaman Riwayat dan
    di "Latest Attendance" pada Home. App Mode v3: baris lembut dengan
    badge status di kanan, jam masuk–pulang di bawahnya.
    Wajib dioper: $row (Attendance), $setting (OfficeSetting|null, buat
    statusBadgeClass()/statusLabel()).
    ---------------------------------------------------------------------
--}}
<div class="history-card flex items-center justify-between gap-3.5">
    <div class="min-w-0">
        <strong class="block text-[14px] font-extrabold">
            {{ $row->date->translatedFormat('d M Y') }}
            @if ($row->session_number > 1)
                <span class="ml-1 text-[11px] font-bold text-muted">· Sesi {{ $row->session_number }}</span>
            @endif
        </strong>
        <span class="mt-0.5 block text-[12px] text-muted">
            {{ match ($row->mode) {
                'wfh' => 'WFH',
                'lapangan' => 'Lapangan',
                'gigs' => 'Gigs',
                default => 'Kantor',
            } }}
            @if ($row->work_context)
                · {{ $row->work_context }}
            @endif
        </span>
        @if ($row->mode === 'kantor' && $row->clock_in_within_radius === false)
            <span class="mt-1 flex items-center gap-1 text-[11px] font-extrabold text-brand-red"><x-icon name="map-pin"
                    class="h-3 w-3" /> Absen masuk di luar radius ({{ $row->clock_in_distance_meters }}m)</span>
        @endif
        @if ($row->auto_closed)
            <span class="mt-1 flex items-center gap-1 text-[11px] font-extrabold text-brand-red"><x-icon name="clock"
                    class="h-3 w-3" /> Ditutup otomatis sistem (lupa checkout)</span>
        @endif
        @if ($row->wasCorrected())
            <p class="mt-2 rounded-xl bg-(--app-blue) p-2.5 text-[11px] leading-relaxed text-ink">
                <strong>Dikoreksi oleh {{ $row->corrector?->name ?? '-' }}</strong>
                ({{ $row->corrected_at->translatedFormat('d M, H:i') }})
                : {{ $row->correction_note }}
                @if ($row->original_clock_in_at || $row->original_clock_out_at)
                    <br>Jam asli sebelum dikoreksi:
                    {{ $row->original_clock_in_at?->format('H:i') ?? '--:--' }} –
                    {{ $row->original_clock_out_at?->format('H:i') ?? '--:--' }}
                @endif
            </p>
        @endif
    </div>
    <div class="flex-none text-right">
        <span class="{{ $row->statusBadgeClass($setting) }}">{{ $row->statusLabel($setting) }}</span>
        <p class="mt-1.5 text-[12px] font-semibold tabular-nums text-muted">
            {{ $row->clock_in_at?->format('H:i') ?? '--:--' }} –
            {{ $row->clock_out_at?->format('H:i') ?? '--:--' }}
        </p>
    </div>
</div>
