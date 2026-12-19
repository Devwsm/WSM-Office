{{--
    employee/home.blade.php
    ---------------------------------------------------------------------
    Home App Mode v3 (2026-12-18) — gaya "Candy Bento" (demo WOS_Candy_
    Bento_V3_1). Urutan kartu mengikuti demo: sapaan -> Today's Work
    Rhythm + Info dari Owner -> Attendance + Leave -> My Work Tracker ->
    widget KPI/Birthday/Milestones/Team Moments. Di HP semuanya satu
    kolom berurutan; di layar >= 1024px jadi grid bento 12 kolom.

    Absen sekarang lewat POPUP (bottom-sheet): kartu absen hanya memuat
    status, jam, maskot, dan tombol; mode kerja, catatan, test lokasi,
    selfie, dan konfirmasi peta ada di popup. Logic: resources/js/
    attendance.js (Alpine `attendanceWidget`). Tombol "+" di bottom nav
    dan ?absen=1 juga membuka popup yang sama.

    Fase 7: mode Lapangan/Gigs boleh multi-sesi per hari. `$attendance`
    adalah sesi yang relevan ditampilkan (sesi terbuka, atau sesi terakhir
    hari ini), BUKAN asumsi "1 baris = 1 hari".
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Home', 'navActive' => 'home', 'wide' => true])

@section('content')
    @php
        $me = auth()->user();
        $heroDate = now()->translatedFormat('l, d F Y');
        $hasRhythm = (\App\Models\OfficeSetting::current()->weeklyRhythm()[now()->dayOfWeek] ?? null) !== null;
        $visibleMemos = $memos->reject(fn($m) => $m->isHiddenBy($me))->take(4);
        $hiddenMemoCount = $memos->filter(fn($m) => $m->isHiddenBy($me))->count();
        $isWorking = (bool) ($attendance?->clock_in_at && !$attendance?->clock_out_at);
        $isFinished = (bool) ($attendance?->clock_out_at && !$canStartNewSession);
        $modeLabel = fn($mode) => match ($mode) {
            'wfh' => 'WFH',
            'lapangan' => 'Lapangan',
            'gigs' => 'Gigs',
            default => 'Kantor',
        };
    @endphp

    {{-- Sapaan --}}
    <section class="app-hero">
        <div class="min-w-0">
            <p class="app-hero-eyebrow">{{ $heroDate }}</p>
            <h1 class="app-hero-title">Hey, {{ explode(' ', $me->name)[0] }}! <span class="app-wave">👋</span></h1>
            @if ($me->job_title || $me->division)
                <p class="app-hero-sub truncate">
                    {{ collect([$me->job_title, $me->division])->filter()->implode(' · ') }}</p>
            @endif
        </div>
        <svg class="app-flower" viewBox="0 0 80 80" aria-hidden="true">
            <g fill="var(--color-brand-yellow)" stroke="var(--color-ink)" stroke-width="1.2">
                @foreach ([0, 45, 90, 135, 180, 225, 270, 315] as $deg)
                    <ellipse cx="40" cy="20" rx="10" ry="19"
                        transform="rotate({{ $deg }} 40 40)" />
                @endforeach
                <circle cx="40" cy="40" r="17" />
            </g>
            <g fill="var(--color-ink)">
                <circle cx="34" cy="37" r="2" />
                <circle cx="46" cy="37" r="2" />
            </g>
            <path d="M33 44 Q40 51 47 44" fill="none" stroke="var(--color-ink)" stroke-width="1.7"
                stroke-linecap="round" />
        </svg>
    </section>

    <div class="app-bento is-pairs">
        {{-- Today's Work Rhythm --}}
        @include('employee._today-rhythm', ['class' => 'span-5'])

        {{-- Info dari Owner (memo). Tiap memo membuka popup: isi lengkap, "Sembunyikan", dan thread
            balasan. Status baca otomatis di sisi server (HomeController::index() ->
            Memo::markAllReadFor()); memo yang belum dibaca diberi titik biru. --}}
        <section x-data="{ showHidden: false }" class="app-card is-lilac {{ $hasRhythm ? 'span-7' : 'span-12' }}">
            <div class="app-card-head mb-3!">
                <h2 class="app-card-title">Info dari Owner</h2>
                <x-icon name="megaphone" class="h-5 w-5 opacity-70" />
            </div>

            @if ($memos->isEmpty())
                <p class="text-[13px] opacity-75">Belum ada memo.</p>
            @else
                <div class="grid gap-2 md:grid-cols-2 min-[1500px]:grid-cols-3">
                    @foreach ($visibleMemos as $memo)
                        @php
                            $isRead = $memo->isReadBy($me);
                            $replyCount = $memo->threadMessages->count();
                        @endphp
                        <div x-data="{ open: false }">
                            <button type="button" @click="open = true" class="app-memo-tile">
                                <span class="min-w-0 flex-1 text-left">
                                    <span class="flex items-center gap-1.5">
                                        <strong class="truncate text-[13.5px] font-extrabold">{{ $memo->title }}</strong>
                                        @unless ($isRead)
                                            <span class="app-dot flex-none bg-brand-blue!" title="Belum dibaca"></span>
                                        @endunless
                                    </span>
                                    <span class="mt-0.5 block text-[12px] opacity-70">{{ $memo->creator->name }} ·
                                        {{ $memo->created_at->translatedFormat('d M Y') }}</span>
                                </span>
                                <span class="flex flex-none items-center gap-2 text-[12px] font-semibold opacity-80">
                                    @if ($replyCount > 0)
                                        {{ $replyCount }} komentar
                                    @endif
                                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                                </span>
                            </button>
                            <x-sheet show="open" :eyebrow="$memo->creator->name . ' · ' . $memo->created_at->translatedFormat('d M Y')" :title="$memo->title">
                                <p class="whitespace-pre-line text-[14px] leading-relaxed">{{ $memo->content }}</p>
                                <form method="POST" action="{{ route('employee.memo.toggleHidden', $memo) }}"
                                    class="mt-3">
                                    @csrf
                                    <button type="submit" class="app-btn is-sm">Sembunyikan</button>
                                </form>
                                @include('memo._thread', [
                                    'memo' => $memo,
                                    'replyRoute' => route('employee.memo.reply', $memo),
                                ])
                            </x-sheet>
                        </div>
                    @endforeach
                </div>

                {{-- Memo yang disembunyikan tetap di-render di DOM; toggle-nya murni Alpine
                    (wajar untuk 3-4 memo/bulan; kalau volumenya jauh lebih besar perlu query terpisah). --}}
                <div class="mt-3 flex items-center justify-between gap-3 text-[12px] font-semibold opacity-80">
                    <span>{{ $memos->count() }} memo</span>
                    @if ($hiddenMemoCount > 0)
                        <button type="button" @click="showHidden = !showHidden"
                            class="font-extrabold underline decoration-dotted"
                            x-text="showHidden ? 'Sembunyikan lagi' : '{{ $hiddenMemoCount }} disembunyikan'"></button>
                    @endif
                </div>
                @if ($hiddenMemoCount > 0)
                    <div x-show="showHidden" x-cloak class="mt-3 grid gap-2 border-t border-ink/15 pt-3">
                        @foreach ($memos->filter(fn($m) => $m->isHiddenBy($me)) as $memo)
                            <div class="rounded-2xl bg-white/50 p-3 opacity-80">
                                <strong class="text-[13px]">{{ $memo->title }}</strong>
                                <span class="block text-[11px] opacity-70">{{ $memo->creator->name }} ·
                                    {{ $memo->created_at->translatedFormat('d M Y') }}</span>
                                <p class="mt-1 line-clamp-2 text-[12px] opacity-80">{{ $memo->content }}</p>
                                <form method="POST" action="{{ route('employee.memo.toggleHidden', $memo) }}"
                                    class="mt-1.5">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-extrabold underline decoration-dotted">
                                        Tampilkan Lagi
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>

        {{-- Peringatan lupa absen pulang --}}
        @if ($forgottenAttendance)
            <div class="app-card app-alert span-12">
                <p class="flex items-center gap-1.5 text-[13px] font-extrabold">
                    <x-icon name="alert" class="h-4 w-4 flex-none" />
                    {{ $forgottenAttendance->auto_closed ? 'Absen pulang tanggal' : 'Kamu belum absen pulang tanggal' }}
                    {{ $forgottenAttendance->date->translatedFormat('d F Y') }}
                    {{ $forgottenAttendance->auto_closed ? 'ditutup otomatis sistem' : '' }}
                </p>
                <p class="mt-1 text-[12.5px] leading-relaxed">Datanya tetap tersimpan (jam masuk
                    {{ $forgottenAttendance->clock_in_at->format('H:i') }}){{ $forgottenAttendance->auto_closed ? ', jam pulang dicatat otomatis karena lupa checkout' : ', tapi jam pulangnya kosong' }}.
                    Ada yang keliru? Ajukan Koreksi Presensi di menu Request, atau sampaikan ke Manajer/Owner.</p>
            </div>
        @endif

        {{-- Attendance --}}
        <div class="span-7 {{ $teamLeaves->isNotEmpty() ? 'rows-2' : '' }} grid content-start gap-4">
            @if ($todayLeave)
                <section class="app-card is-blue app-deco">
                    <span class="app-status-pill">Status Kehadiran</span>
                    <p class="mt-4 text-[1.65rem] font-extrabold leading-tight tracking-tight">Kamu sedang
                        {{ $todayLeave->typeLabel() }} hari ini</p>
                    <p class="mt-1 text-[13px] opacity-75">
                        {{ $todayLeave->start_date->translatedFormat('d M Y') }}
                        @if (!$todayLeave->start_date->isSameDay($todayLeave->end_date))
                            – {{ $todayLeave->end_date->translatedFormat('d M Y') }}
                        @endif
                        · disetujui oleh {{ $todayLeave->approver?->name ?? '-' }}
                    </p>
                    <p class="mt-3 text-[12.5px] opacity-75">Nggak perlu absen selama masa izin/cuti ini. Cek detail di
                        menu Request.</p>
                </section>
                <div class="grid grid-cols-2 gap-3">
                    @include('employee._metrics')
                </div>
            @else
                <div x-data="attendanceWidget({
                    defaultMode: {{ \Illuminate\Support\Js::from($attendance->mode ?? 'kantor') }},
                    officeLat: {{ \Illuminate\Support\Js::from($officeSetting->latitude) }},
                    officeLng: {{ \Illuminate\Support\Js::from($officeSetting->longitude) }},
                    officeName: {{ \Illuminate\Support\Js::from($officeSetting->office_name) }},
                    radiusMeters: {{ \Illuminate\Support\Js::from($officeSetting->radius_meters) }},
                    hasClockIn: {{ \Illuminate\Support\Js::from($isWorking) }},
                    canAct: {{ \Illuminate\Support\Js::from(!$isFinished) }},
                })" id="attendance-card" class="app-att-wrap scroll-mt-24">

                    {{-- Form tersembunyi — hidden input diisi dari JS saat user konfirmasi di popup --}}
                    <form x-ref="clockInForm" method="POST" action="{{ route('employee.attendance.clockIn') }}"
                        class="hidden">
                        @csrf
                        <input type="hidden" name="mode">
                        <input type="hidden" name="work_context">
                        <input type="hidden" name="lat">
                        <input type="hidden" name="lng">
                        <input type="hidden" name="accuracy">
                        <input type="hidden" name="photo">
                    </form>
                    <form x-ref="clockOutForm" method="POST" action="{{ route('employee.attendance.clockOut') }}"
                        class="hidden">
                        @csrf
                        <input type="hidden" name="lat">
                        <input type="hidden" name="lng">
                        <input type="hidden" name="accuracy">
                        <input type="hidden" name="photo">
                    </form>

                    <section class="app-card app-deco app-att">
                        <div class="att-top grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3">
                            <div class="min-w-0">
                                <h2 class="app-card-title mb-2!">Attendance</h2>
                                @if ($isFinished)
                                    <span class="app-status-pill bg-(--app-soft)!">Selesai</span>
                                @elseif ($isWorking)
                                    <span class="app-status-pill bg-brand-green!"><span
                                            class="app-dot is-live"></span>Sedang Bekerja</span>
                                @else
                                    <span class="app-status-pill bg-brand-yellow!">
                                        {{ $canStartNewSession && $sessions->isNotEmpty() ? 'Mau Absen Sesi Baru?' : 'Belum Absen' }}</span>
                                @endif
                                <div x-data="liveClock()" class="mt-3">
                                    <div class="app-clock" x-text="time">--:--:--</div>
                                    <p class="mt-1.5 text-[12px] font-semibold text-muted">Jam Jakarta · WIB</p>
                                </div>
                                @if ($attendance?->clock_in_at)
                                    <p class="mt-1 text-[13px] font-bold">
                                        {{ $isFinished ? 'Masuk' : 'Check in' }}
                                        {{ $attendance->clock_in_at->format('H:i') }}
                                        @if ($isFinished)
                                            · Pulang {{ $attendance->clock_out_at->format('H:i') }}
                                        @endif
                                        · {{ $modeLabel($attendance->mode) }}
                                    </p>
                                @endif
                            </div>
                            {{-- Maskot: ilustrasi berganti sesuai jam WIB (sprite 5 pose) --}}
                            <div x-data="moodMascot({ sprite: {{ \Illuminate\Support\Js::from(asset('aset/wos-mood.webp')) }} })" class="flex flex-col items-center gap-1"
                                style="min-width: 5.5rem">
                                <div class="mood-figure" :style="figureStyle" role="img" :aria-label="alt">
                                </div>
                                <span class="mood-caption" x-text="caption">Fokus kerja</span>
                            </div>
                        </div>

                        @if ($isFinished)
                            <div class="att-actions mt-4">
                                <span class="{{ $attendance->statusBadgeClass($officeSetting) }}">
                                    {{ $attendance->statusLabel($officeSetting) }}
                                </span>
                            </div>
                        @else
                            <div class="att-actions">
                                <button type="button" @click="openSheet()" :disabled="geoLoading" class="app-cta mt-4">
                                    <span x-text="hasClockIn ? 'Absen Pulang' : 'Absen Masuk'">Absen</span>
                                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                                </button>
                                <div class="app-minibtns mt-2.5">
                                    <button type="button" @click="quickTest()" class="app-btn is-sm"><x-icon
                                            name="map-pin" class="h-3.5 w-3.5" /> Test Lokasi</button>
                                    <button type="button" @click="quickSelfie()" class="app-btn is-sm"><x-icon
                                            name="camera" class="h-3.5 w-3.5" /> Selfie</button>
                                    <button type="button" @click="openSheet()" class="app-btn is-sm">Menu
                                        Absensi</button>
                                </div>
                            </div>
                        @endif

                        {{-- Fase 7: ringkasan sesi hari ini, hanya kalau sudah ada >1 sesi (mode Lapangan/Gigs) --}}
                        @if ($sessions->count() > 1)
                            <div class="att-sessions mt-4 grid gap-1.5 rounded-2xl bg-[#f4f5f9] p-3">
                                <p class="app-label mb-0.5">Sesi Hari Ini</p>
                                @foreach ($sessions as $session)
                                    <div class="flex items-center justify-between text-[12.5px]">
                                        <span>Sesi {{ $session->session_number }} ·
                                            {{ $modeLabel($session->mode) }}</span>
                                        <span class="font-semibold tabular-nums text-muted">
                                            {{ $session->clock_in_at?->format('H:i') ?? '--:--' }} –
                                            {{ $session->clock_out_at?->format('H:i') ?? 'berjalan' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="att-metrics mt-4 grid grid-cols-2 gap-2.5">
                            @include('employee._metrics')
                        </div>

                        {{-- Latest Attendance (padanan historyCards(id,5) prototype) --}}
                        <div class="att-latest mt-4 border-t border-ink/10 pt-3.5">
                            <div class="mb-2.5 flex items-center justify-between gap-3">
                                <p class="app-label">Latest Attendance</p>
                                <a href="{{ route('employee.attendance.history') }}" class="app-btn is-sm min-h-8!">Lihat
                                    semua</a>
                            </div>
                            @if ($latestAttendance->isEmpty())
                                <p class="text-[13px] text-muted">Belum ada riwayat.</p>
                            @else
                                <div class="grid gap-2 xl:grid-cols-2">
                                    @foreach ($latestAttendance as $row)
                                        @include('employee.attendance._history-card', [
                                            'row' => $row,
                                            'setting' => $officeSetting,
                                        ])
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- ===== Popup absen (bottom-sheet) ===== --}}
                    @unless ($isFinished)
                        <x-sheet show="sheetOpen" close="closeSheet()" size="lg"
                            title-expr="step === 'map' ? (mapIntent === 'test' ? 'Test Lokasi' : (modalPurpose === 'clockIn' ? 'Konfirmasi Absen Masuk' : 'Konfirmasi Absen Pulang')) : (modalPurpose === 'clockIn' ? 'Absen Masuk' : 'Absen Pulang')"
                            title="Absen" :sub="$isWorking && $attendance
                                ? 'Sesi aktif · ' .
                                    $modeLabel($attendance->mode) .
                                    ' · masuk ' .
                                    $attendance->clock_in_at->format('H:i')
                                : now()->translatedFormat('l, d F Y')">

                            {{-- Langkah 1: form --}}
                            <div x-show="step === 'form'" class="grid gap-3.5">
                                <div x-show="!hasClockIn" class="grid gap-2">
                                    <p class="field-label-wsm">Mode kerja</p>
                                    <div class="mode-toggle-wsm">
                                        <button type="button" @click="mode = 'kantor'" class="mode-toggle-wsm-btn"
                                            :class="mode === 'kantor' ? 'active' : ''"><span aria-hidden="true">🏢</span>
                                            Kantor</button>
                                        <button type="button" @click="mode = 'wfh'" class="mode-toggle-wsm-btn"
                                            :class="mode === 'wfh' ? 'active' : ''"><span aria-hidden="true">🏠</span>
                                            WFH</button>
                                        <button type="button" @click="mode = 'lapangan'" class="mode-toggle-wsm-btn"
                                            :class="mode === 'lapangan' ? 'active' : ''"><span aria-hidden="true">🚗</span>
                                            Lapangan</button>
                                        <button type="button" @click="mode = 'gigs'" class="mode-toggle-wsm-btn"
                                            :class="mode === 'gigs' ? 'active' : ''"><span aria-hidden="true">🎤</span>
                                            Gigs</button>
                                    </div>
                                    <p class="text-[12px] text-muted" x-show="mode === 'lapangan' || mode === 'gigs'">
                                        Mode ini boleh absen masuk-pulang berkali-kali dalam sehari (per kunjungan/acara).
                                    </p>
                                    <input x-model="workContext" type="text" maxlength="255"
                                        placeholder="Catatan (opsional) — mis. nama project/lokasi" class="input-wsm">
                                </div>

                                {{-- Peringatan kalau lokasi kantor belum diset (padanan officeCheckinNotice prototype) --}}
                                @if (!$officeSetting->geo_attendance_enabled || !$officeSetting->latitude || !$officeSetting->longitude)
                                    <div x-show="!hasClockIn && mode === 'kantor'"
                                        class="app-alert rounded-2xl border px-3.5 py-3 text-[12px] leading-relaxed">
                                        Lokasi kantor belum dikonfigurasi. WFO check-in akan diblok sampai CEO / HR Admin
                                        menyimpan titik kantor.
                                    </div>
                                @endif

                                {{-- Geo --}}
                                <div class="geo-status-wsm">
                                    <div class="min-w-0">
                                        <strong class="flex items-center gap-1.5 text-[13px]"><x-icon name="map-pin"
                                                class="h-4 w-4" /> Geo Tag</strong>
                                        <span class="mt-0.5 block text-[12px] text-muted" x-show="!geo">Lokasi direkam
                                            otomatis saat kamu absen.</span>
                                        <span class="mt-0.5 block text-[12px] text-muted" x-show="geo && mode === 'kantor'"
                                            x-text="distance !== null ? distance + 'm dari kantor' + (withinRadius ? ' — dalam radius' : ' — DI LUAR RADIUS') : ''"></span>
                                        <span class="mt-0.5 block text-[12px] text-muted"
                                            x-show="geo && mode !== 'kantor'">Lokasi kebaca (radius kantor tidak dicek untuk
                                            mode ini).</span>
                                    </div>
                                    <button type="button" @click="testLocation()" :disabled="geoLoading"
                                        class="app-btn is-sm flex-none">
                                        <span x-show="!geoLoading">Test Lokasi</span>
                                        <span x-show="geoLoading">Mencari...</span>
                                    </button>
                                </div>

                                {{-- Selfie opsional --}}
                                <div class="geo-status-wsm">
                                    <div
                                        class="grid h-14 w-14 flex-none place-items-center overflow-hidden rounded-2xl bg-white text-muted">
                                        <template x-if="photoDataUrl"><img :src="photoDataUrl"
                                                class="h-full w-full object-cover" alt="Preview selfie"></template>
                                        <template x-if="!photoDataUrl"><x-icon name="camera" class="h-6 w-6" /></template>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <strong class="block text-[13px]">Foto Selfie (opsional)</strong>
                                        <span class="mt-0.5 block text-[12px] text-muted">Langsung dari kamera, bukan dari
                                            galeri.</span>
                                        <button type="button" x-show="photoDataUrl" @click="removePhoto()"
                                            class="mt-1 text-[12px] font-extrabold text-brand-red">Hapus foto</button>
                                    </div>
                                    <label class="app-btn is-sm flex-none cursor-pointer">
                                        <span
                                            x-text="photoLoading ? 'Memproses...' : (photoDataUrl ? 'Ganti' : 'Ambil Foto')">Ambil
                                            Foto</span>
                                        <input x-ref="photoInput" @change="handlePhotoInput($event)" type="file"
                                            accept="image/*" capture="user" class="hidden">
                                    </label>
                                </div>

                                <button type="button" @click="proceed()" :disabled="geoLoading || submitting"
                                    class="app-cta" :class="hasClockIn ? 'is-mint' : ''">
                                    <span x-show="!geoLoading"
                                        x-text="hasClockIn ? 'Absen Pulang' : 'Absen Masuk'">Absen</span>
                                    <span x-show="geoLoading">Mencari lokasi...</span>
                                </button>
                            </div>

                            {{-- Langkah 2: peta + konfirmasi (juga dipakai Test Lokasi) --}}
                            <div x-show="step === 'map'" class="grid gap-3">
                                <div class="wsm-map" x-ref="mapEl"></div>
                                <div>
                                    <template x-if="mode === 'kantor'">
                                        <p class="text-[13px]"
                                            :class="withinRadius === false ? 'text-brand-red font-extrabold' : ''">
                                            <span x-text="distance"></span>m dari <span x-text="officeName"></span> —
                                            <span
                                                x-text="withinRadius ? 'dalam radius ' + radiusMeters + 'm' : 'DI LUAR radius ' + radiusMeters + 'm'"></span>
                                        </p>
                                    </template>
                                    <template x-if="mode !== 'kantor'">
                                        <p class="text-[13px]">Radius kantor tidak dicek untuk mode ini, lokasi tetap dicatat.
                                        </p>
                                    </template>
                                    <p class="mt-1 text-[12px] text-muted"
                                        x-show="withinRadius === false && mode === 'kantor' && mapIntent === 'confirm'">
                                        Tetap boleh absen, tapi bakal tercatat "di luar radius" di rekap Manajer/Owner.
                                    </p>
                                </div>
                                <template x-if="mapIntent === 'confirm'">
                                    <div class="flex gap-2.5">
                                        <button type="button" @click="backToForm()"
                                            class="btn-wsm-white flex-1">Kembali</button>
                                        <button type="button" @click="confirmSubmit()" :disabled="submitting"
                                            class="btn-wsm-black flex-[1.4]">
                                            <span x-show="!submitting">Ya, Absen Sekarang</span>
                                            <span x-show="submitting">Menyimpan...</span>
                                        </button>
                                    </div>
                                </template>
                                <template x-if="mapIntent === 'test'">
                                    <button type="button" @click="backToForm()"
                                        class="btn-wsm-black w-full">Selesai</button>
                                </template>
                            </div>
                        </x-sheet>
                    @endunless
                </div>
            @endif
        </div>

        {{-- Paid Leave & Jadwal Cuti --}}
        @include('employee._paid-leave', ['class' => 'span-5'])
        @include('employee._team-leave-list', ['class' => 'span-5'])

        {{-- My Work Tracker (8 task teratas; sisanya di halaman lengkap) --}}
        @include('employee._work-tracker', ['class' => 'span-12'])

        {{-- KPI / Birthday / Milestones / Team Moments --}}
        @include('employee._widgets', ['class' => 'span-12'])

        {{-- Entry point Team Overview (manajer/owner) --}}
        @include('employee._team-overview', ['class' => 'span-12'])
    </div>
@endsection
