{{--
    employee/_widgets.blade.php
    ---------------------------------------------------------------------
    4 widget kecil Home (padanan demo Candy Bento): My KPI (biru), Birthday
    (lilac), Milestones (lemon), Team Moments (mint). Tiap widget membuka
    popup berisi detail. Menggantikan _kpi, _milestones, dan _team-moments
    di Home. Data: $kpis & $teamMoments dari HomeController; Birthday /
    Milestones dari model User (birth_date, join_date) — kalau belum diisi
    Owner, widget menampilkan pesan "belum diset" (seperti prototype).
    ---------------------------------------------------------------------
--}}
@php
    $me = auth()->user();
    $birthday = $me->nextBirthdayOccurrence();
    $anniversary = $me->nextWorkAnniversaryOccurrence();
    $serviceLabel = $me->serviceDurationLabel();
    $kpiAvg = $kpis->isNotEmpty() ? (int) round($kpis->avg(fn($k) => $k->achievementPct())) : null;
    $firstMoment = $teamMoments->first();
@endphp
<div class="{{ $class ?? '' }} grid grid-cols-2 gap-3 md:grid-cols-4" x-data="{ kpi: false, bday: false, mile: false, team: false }">
    {{-- My KPI --}}
    <button type="button" @click="kpi = true" class="app-card app-widget is-blue app-lift">
        <span class="app-widget-title">My KPI <x-icon name="trending" class="h-5 w-5 opacity-70" /></span>
        <span>
            <span class="app-widget-value block">{{ $kpiAvg !== null ? $kpiAvg . '%' : '—' }}</span>
            <span class="app-widget-note mt-1 block">
                {{ $kpis->isEmpty() ? 'Belum diset oleh Owner / Manajer' : $kpis->count() . ' KPI aktif · rata-rata capaian' }}
            </span>
        </span>
    </button>
    {{-- Birthday --}}
    <button type="button" @click="bday = true" class="app-card app-widget is-lilac app-lift">
        <span class="app-widget-title">Birthday <x-icon name="cake" class="h-5 w-5 opacity-70" /></span>
        <span>
            <span
                class="app-widget-value block">{{ $birthday ? $birthday['date']->translatedFormat('d M') : '—' }}</span>
            <span class="app-widget-note mt-1 block">
                @if ($birthday)
                    {{ $birthday['days'] === 0 ? 'Hari ini! 🎉' : $birthday['days'] . ' hari lagi' }}
                @else
                    Birth date belum diset oleh Owner
                @endif
            </span>
        </span>
    </button>
    {{-- Milestones --}}
    <button type="button" @click="mile = true" class="app-card app-widget is-lemon app-lift">
        <span class="app-widget-title">Milestones <x-icon name="award" class="h-5 w-5 opacity-70" /></span>
        <span>
            <span class="app-widget-value block">{{ $serviceLabel ?? '—' }}</span>
            <span class="app-widget-note mt-1 block">
                @if ($serviceLabel)
                    Sejak {{ $me->join_date->translatedFormat('d M Y') }}@if ($anniversary)
                        ·
                        {{ $anniversary['days'] === 0 ? 'anniversary hari ini' : $anniversary['days'] . ' hari ke anniversary' }}
                    @endif
                @else
                    Join date belum diset oleh Owner
                @endif
            </span>
        </span>
    </button>
    {{-- Team Moments --}}
    <button type="button" @click="team = true" class="app-card app-widget is-mint app-lift">
        <span class="app-widget-title">Team Moments <x-icon name="party" class="h-5 w-5 opacity-70" /></span>
        <span>
            @if ($firstMoment)
                <span class="app-widget-value block truncate">{{ $firstMoment['user']->name }}
                    {{ $firstMoment['type'] === 'birthday' ? '🎂' : '🎉' }}</span>
                <span class="app-widget-note mt-1 block">
                    {{ $firstMoment['type'] === 'birthday' ? 'Birthday' : 'Work Anniversary' }}
                    @if ($firstMoment['years'])
                        · {{ $firstMoment['years'] }} tahun
                    @endif
                    · {{ $firstMoment['date']->translatedFormat('d M') }}
                </span>
            @else
                <span class="app-widget-value block">—</span>
                <span class="app-widget-note mt-1 block">Belum ada momen 45 hari ke depan</span>
            @endif
        </span>
    </button>

    {{-- Popup: My KPI --}}
    <x-sheet show="kpi" title="My KPI" size="lg">
        @if ($kpis->isEmpty())
            <p class="text-sm leading-relaxed">KPI belum diset oleh Owner / Manajer. Penilaian dikelola melalui KPI
                &amp;
                Performance.</p>
        @else
            <div class="grid gap-3">
                @foreach ($kpis as $kpi)
                    @php $pct = min(100, max(0, $kpi->achievementPct())); @endphp
                    <article class="app-tile">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span
                                    class="text-[10.5px] font-extrabold uppercase tracking-wide text-muted">{{ $kpi->period }}</span>
                                <h3 class="text-[13.5px] font-extrabold leading-tight">{{ $kpi->title }}</h3>
                            </div>
                            <span
                                class="{{ $kpi->achievementBadgeClass() }} flex-none">{{ round($kpi->achievementPct()) }}%</span>
                        </div>
                        <p class="mt-2 text-sm font-extrabold">
                            {{ \App\Models\Kpi::formatNumber($kpi->current) }}
                            <small class="text-[11.5px] font-bold text-muted">/
                                {{ \App\Models\Kpi::formatNumber($kpi->target) }}
                                {{ $kpi->unit }}</small>
                        </p>
                        <div class="app-progress mt-2 bg-white!"><i class="{{ $kpi->progressBarClass() }}"
                                style="width: {{ $pct }}%"></i></div>
                        <div class="mt-2 flex items-center justify-between text-[11px] text-muted">
                            <span>Weight {{ \App\Models\Kpi::formatNumber($kpi->weight) }}%</span>
                            <span>Due {{ $kpi->due_date?->translatedFormat('d M') ?? '-' }}</span>
                        </div>
                        @if ($kpi->owner_note)
                            <p class="mt-2 text-[12px] text-muted">{{ $kpi->owner_note }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </x-sheet>

    {{-- Popup: Birthday --}}
    <x-sheet show="bday" title="Birthday" size="sm">
        <p class="text-[15px] leading-relaxed">
            @if ($birthday)
                <strong>{{ $birthday['date']->translatedFormat('d F') }}</strong> ·
                {{ $birthday['days'] === 0 ? 'hari ini! 🎉' : $birthday['days'] . ' hari lagi' }}
            @else
                Birth date belum diset oleh Owner di Master Karyawan.
            @endif
        </p>
    </x-sheet>

    {{-- Popup: Milestones --}}
    <x-sheet show="mile" title="Milestones" size="sm">
        @if ($serviceLabel)
            <dl class="grid gap-2.5 text-[15px]">
                <div class="app-tile flex items-center justify-between gap-3">
                    <dt class="text-muted">Bergabung</dt>
                    <dd class="font-extrabold">{{ $me->join_date->translatedFormat('d M Y') }}</dd>
                </div>
                <div class="app-tile flex items-center justify-between gap-3">
                    <dt class="text-muted">Masa kerja</dt>
                    <dd class="font-extrabold">{{ $serviceLabel }}</dd>
                </div>
                @if ($anniversary)
                    <div class="app-tile flex items-center justify-between gap-3">
                        <dt class="text-muted">Anniversary</dt>
                        <dd class="font-extrabold">{{ $anniversary['date']->translatedFormat('d M') }} ·
                            {{ $anniversary['days'] === 0 ? 'hari ini' : $anniversary['days'] . ' hari lagi' }}</dd>
                    </div>
                @endif
            </dl>
        @else
            <p class="text-[15px]">Join date belum diset oleh Owner di Master Karyawan.</p>
        @endif
    </x-sheet>

    {{-- Popup: Team Moments --}}
    <x-sheet show="team" title="Team Moments" sub="Ulang tahun & work anniversary tim, 45 hari ke depan."
        size="sm">
        @if ($teamMoments->isEmpty())
            <p class="text-[15px]">Belum ada momen tim dalam 45 hari ke depan.</p>
        @else
            <div class="grid gap-2.5">
                @foreach ($teamMoments as $row)
                    <div class="app-tile flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <strong class="block truncate text-[14px] font-extrabold">
                                {{ $row['type'] === 'birthday' ? '🎂' : '🎉' }} {{ $row['user']->name }}</strong>
                            <span class="text-[12px] text-muted">
                                {{ $row['type'] === 'birthday' ? 'Birthday' : 'Work Anniversary' }}
                                @if ($row['years'])
                                    · {{ $row['years'] }} tahun
                                @endif
                            </span>
                        </div>
                        <span class="app-pill is-white flex-none">{{ $row['date']->translatedFormat('d M') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </x-sheet>
</div>
