{{--
    employee/home.blade.php
    ---------------------------------------------------------------------
    Fase 4 — kartu absen fungsional: mode Kantor/WFH, "Test Lokasi"
    (map + radius, biar karyawan sadar sebelum absen jauh dari kantor),
    foto selfie opsional (kamera langsung, bukan galeri), dan modal
    konfirmasi map + jarak sebelum absen beneran tersimpan.
    Logic ada di resources/js/attendance.js (Alpine component
    `attendanceWidget`).

    Fase 7 nambah mode Lapangan/Gigs (boleh multi-sesi per hari — lihat
    $sessions/$canStartNewSession dari HomeController). `$attendance`
    yang dioper ke sini sekarang representasi "sesi yang relevan buat
    ditampilin" (sesi terbuka kalau ada, kalau enggak sesi terakhir hari
    ini), BUKAN lagi asumsi "1 baris = 1 hari".
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Home', 'navActive' => 'home'])

@section('content')
    @php
        $heroHour = now()->hour;
        $heroGreet = match (true) {
            $heroHour < 11 => 'Selamat pagi',
            $heroHour < 15 => 'Selamat siang',
            $heroHour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    @endphp
    <section class="employee-hero app-hero">
        <p class="app-hero-eyebrow">{{ $heroGreet }} · {{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="app-hero-title">Halo, {{ explode(' ', auth()->user()->name)[0] }} <span class="app-wave">👋</span></h1>
        @if (auth()->user()->job_title || auth()->user()->division)
            <div class="mt-3 flex flex-wrap gap-1.5">
                @if (auth()->user()->job_title)
                    <span class="app-chip">{{ auth()->user()->job_title }}</span>
                @endif
                @if (auth()->user()->division)
                    <span class="app-chip">{{ auth()->user()->division }}</span>
                @endif
            </div>
        @endif
    </section>

    {{-- Polish (2026-09-13, dari audit prototype v32) -- posisi kartu
         "Info dari Owner" (memo) DIPINDAH ke sini, tepat setelah hero,
         SEBELUM Milestones/Paid Leave/kartu absen -- sebelumnya kartu
         ini ditaruh paling bawah Home, padahal prototype (renderEmployeeHome
         v18, employeeMemoMarkup) naronya di urutan paling awal. --}}
    @php
        $me = auth()->user();
        $visibleMemos = $memos->reject(fn($m) => $m->isHiddenBy($me))->take(4);
        $hiddenMemoCount = $memos->filter(fn($m) => $m->isHiddenBy($me))->count();
    @endphp
    <div x-data="{ showHidden: false }" class="app-card">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="app-label">Info dari Owner</p>
            @if ($hiddenMemoCount > 0)
                <button type="button" @click="showHidden = !showHidden"
                    class="text-[10px] font-extrabold text-muted underline decoration-dotted"
                    x-text="showHidden ? 'Sembunyikan lagi' : '{{ $hiddenMemoCount }} disembunyikan'"></button>
            @endif
        </div>

        @if ($memos->isEmpty())
            <p class="text-xs text-muted">Belum ada memo.</p>
        @else
            <div class="grid gap-3">
                @foreach ($visibleMemos as $memo)
                    {{-- Tiap pengumuman = kartu yang bisa dibuka (dropdown). Header (tombol)
                         menampilkan judul, pengirim, cuplikan, jumlah balasan; isi lengkap,
                         thread balasan, form balas, dan "Sembunyikan" ada di bagian bawah
                         yang terbuka saat kartu diketuk. Memo yang belum dibaca diberi
                         ring biru. Status baca tetap otomatis di sisi server
                         (HomeController::index() -> Memo::markAllReadFor()). --}}
                    @php
                        $isRead = $memo->isReadBy($me);
                        $replyCount = $memo->threadMessages->count();
                    @endphp
                    <div x-data="{ open: false }"
                        class="overflow-hidden rounded-3xl border {{ $isRead ? 'border-[#eee8df] bg-[#faf8f3]' : 'border-brand-blue-light bg-white ring-1 ring-brand-blue-light/40' }}">
                        <button type="button" @click="open = !open" :aria-expanded="open ? 'true' : 'false'"
                            aria-controls="memo-body-{{ $memo->id }}"
                            class="flex w-full items-start gap-3 p-3.5 text-left">
                            <span
                                class="mt-0.5 grid h-8 w-8 flex-none place-items-center rounded-xl {{ $memo->pinned ? 'bg-[#fff3d6] text-[#a8873d]' : 'bg-[#f2f0eb] text-ink' }}">
                                <x-icon name="{{ $memo->pinned ? 'star' : 'message' }}" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-1.5">
                                    <strong class="truncate text-[13px] leading-snug">{{ $memo->title }}</strong>
                                    @unless ($isRead)
                                        <span class="h-2 w-2 flex-none rounded-full bg-brand-blue" title="Belum dibaca"></span>
                                    @endunless
                                </span>
                                <span class="mt-0.5 block text-[11px] text-muted">{{ $memo->creator->name }} ·
                                    {{ $memo->created_at->translatedFormat('d M Y') }}</span>
                                <span x-show="!open"
                                    class="mt-1 line-clamp-1 text-xs text-muted">{{ $memo->content }}</span>
                            </span>
                            <span class="flex flex-none items-center gap-2 pt-0.5">
                                @if ($replyCount > 0)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-[#f2f0eb] px-2 py-1 text-[10px] font-extrabold text-[#5e5951]">
                                        <x-icon name="message" class="h-3 w-3" />{{ $replyCount }}
                                    </span>
                                @endif
                                <x-icon name="chevron-down" class="h-4 w-4 text-muted transition-transform"
                                    ::class="open ? 'rotate-180' : ''" />
                            </span>
                        </button>

                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms id="memo-body-{{ $memo->id }}"
                            class="border-t border-[#eee8df] px-3.5 pb-3.5 pt-3">
                            <p class="whitespace-pre-line text-[13px] leading-relaxed text-[#4d4943]">{{ $memo->content }}
                            </p>

                            <form method="POST" action="{{ route('employee.memo.toggleHidden', $memo) }}" class="mt-2.5">
                                @csrf
                                <button type="submit"
                                    class="text-[11px] font-extrabold text-[#5e5951] underline decoration-dotted">
                                    Sembunyikan
                                </button>
                            </form>

                            @include('memo._thread', [
                                'memo' => $memo,
                                'replyRoute' => route('employee.memo.reply', $memo),
                            ])
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Memo yang disembunyikan — sengaja tetap di-render di DOM
                 (bukan lewat request baru), toggle-nya murni CSS/Alpine.
                 Wajar buat 3-4 item/bulan kayak konteks perusahaan ini,
                 lihat README kalau volume memo-nya jauh lebih besar
                 nanti (baru perlu pindah ke query terpisah). --}}
            @if ($hiddenMemoCount > 0)
                <div x-show="showHidden" x-cloak class="mt-3 grid gap-3 border-t border-[#eee8df] pt-3">
                    @foreach ($memos->filter(fn($m) => $m->isHiddenBy($me)) as $memo)
                        <div class="opacity-60">
                            <div class="flex items-center gap-1.5">
                                <strong class="text-xs">{{ $memo->title }}</strong>
                            </div>
                            <span class="text-[10px] text-muted">{{ $memo->creator->name }} ·
                                {{ $memo->created_at->translatedFormat('d M Y') }}</span>
                            <p class="mt-1 line-clamp-2 text-xs text-muted">{{ $memo->content }}</p>
                            <form method="POST" action="{{ route('employee.memo.toggleHidden', $memo) }}" class="mt-1.5">
                                @csrf
                                <button type="submit"
                                    class="text-[10px] font-extrabold text-[#5e5951] underline decoration-dotted">
                                    Tampilkan Lagi
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    {{-- Polish (2026-09-28, dari audit tampilan absensi vs screenshot
         prototype) — kartu "Today's Work Rhythm", tampil tepat
         sebelum Milestones (posisi dikonfirmasi dari screenshot app
         prototype yang beneran jalan). Lihat employee/_today-rhythm.blade.php. --}}
    @include('employee._today-rhythm')

    {{-- App Mode quick win (2026-09-09) — Milestones (Lama Bekerja,
         Birthday, Work Anniversary), padanan employeeCelebrationMarkup
         di prototype. Lihat employee/_milestones.blade.php. --}}
    @include('employee._milestones')

    {{-- App Mode quick win (2026-09-09, ronde 5) — banner "Paid Leave",
         padanan paidLeaveBannerV18 di prototype. Posisi PERSIS
         prototype: tepat setelah Milestones, sebelum banner "Cuti Tim
         Bulan Ini" di bawah ini. Lihat employee/_paid-leave.blade.php. --}}
    @include('employee._paid-leave')

    {{-- Fase 8: banner cuti tim bulan ini — cuti_tahunan & izin_pribadi
         doang (izin_sakit privat, sengaja gak diumumin). --}}
    @if ($teamLeavesThisMonth->isNotEmpty())
        <div class="app-card">
            <p class="app-label">Cuti Tim Bulan Ini</p>
            <div class="mt-3 grid gap-2">
                @foreach ($teamLeavesThisMonth as $leave)
                    <p class="text-xs text-muted">
                        <strong class="text-ink">{{ $leave->user->name }}</strong> — {{ $leave->typeLabel() }},
                        {{ $leave->start_date->translatedFormat('d M') }}
                        @if (!$leave->start_date->isSameDay($leave->end_date))
                            – {{ $leave->end_date->translatedFormat('d M') }}
                        @endif
                    </p>
                @endforeach
            </div>
        </div>
    @endif

    @if ($forgottenAttendance)
        <div class="rounded-3xl border border-[#f1c7c2] bg-[#fff0ee] p-4 text-[#a83d35]">
            <p class="text-xs font-black"><x-icon name="alert" class="mr-1 inline-block h-3.5 w-3.5 align-[-2px]" />
                {{ $forgottenAttendance->auto_closed ? 'Absen pulang tanggal' : 'Kamu belum absen pulang tanggal' }}
                {{ $forgottenAttendance->date->translatedFormat('d F Y') }}
                {{ $forgottenAttendance->auto_closed ? 'ditutup otomatis sistem' : '' }}</p>
            <p class="mt-1 text-[11px]">Datanya tetap tersimpan (jam masuk
                {{ $forgottenAttendance->clock_in_at->format('H:i') }}){{ $forgottenAttendance->auto_closed ? ', jam pulang dicatat otomatis karena lupa checkout' : ', tapi jam pulangnya kosong' }}.
                Ada yang keliru? Sampaikan langsung ke Manajer/Owner buat dikoreksi.</p>
        </div>
    @endif

    @if ($todayLeave)
        <div class="app-status-card app-deco bg-brand-blue text-white">
            <span class="app-status-pill">Status Kehadiran</span>
            <p class="mt-4 text-[26px] leading-tight font-black tracking-tight">Kamu sedang {{ $todayLeave->typeLabel() }}
                hari ini</p>
            <p class="mt-1 text-xs text-white/70">
                {{ $todayLeave->start_date->translatedFormat('d M Y') }}
                @if (!$todayLeave->start_date->isSameDay($todayLeave->end_date))
                    – {{ $todayLeave->end_date->translatedFormat('d M Y') }}
                @endif
                · disetujui oleh {{ $todayLeave->approver?->name ?? '-' }}
            </p>
            <p class="mt-3 text-[11px] text-white/70">Nggak perlu absen selama masa izin/cuti ini. Cek detail di menu
                Request.</p>
        </div>
    @else
        {{-- Fase 7: ringkasan sesi hari ini, cuma muncul kalau udah ada >1 sesi (mode Lapangan/Gigs) --}}
        @if ($sessions->count() > 1)
            <div class="app-card mb-3.5">
                <p class="app-label mb-2">Sesi Hari Ini</p>
                <div class="grid gap-1.5">
                    @foreach ($sessions as $session)
                        <div class="flex items-center justify-between text-xs">
                            <span>Sesi {{ $session->session_number }} ·
                                {{ match ($session->mode) {
                                    'wfh' => 'WFH',
                                    'lapangan' => 'Lapangan',
                                    'gigs' => 'Gigs',
                                    default => 'Kantor',
                                } }}</span>
                            <span class="text-muted">
                                {{ $session->clock_in_at?->format('H:i') ?? '--:--' }} –
                                {{ $session->clock_out_at?->format('H:i') ?? 'berjalan' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div x-data="attendanceWidget({
            defaultMode: {{ \Illuminate\Support\Js::from($attendance->mode ?? 'kantor') }},
            officeLat: {{ \Illuminate\Support\Js::from($officeSetting->latitude) }},
            officeLng: {{ \Illuminate\Support\Js::from($officeSetting->longitude) }},
            officeName: {{ \Illuminate\Support\Js::from($officeSetting->office_name) }},
            radiusMeters: {{ \Illuminate\Support\Js::from($officeSetting->radius_meters) }},
            hasClockIn: {{ \Illuminate\Support\Js::from((bool) ($attendance?->clock_in_at && !$attendance?->clock_out_at)) }},
        })" id="attendance-card" class="scroll-mt-6">

            {{-- Form tersembunyi — hidden input diisi dari JS pas user konfirmasi di modal --}}
            <form x-ref="clockInForm" method="POST" action="{{ route('employee.attendance.clockIn') }}" class="hidden">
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

            @if ($attendance?->clock_out_at && !$canStartNewSession)
                {{-- Selesai (Kantor/WFH, gak bisa sesi baru) --}}
                <div class="app-status-card bg-[#e4dfd5] text-[#4a463f]">
                    <span class="app-status-pill">Status Kehadiran</span>
                    <p class="mt-4 text-[26px] leading-tight font-black tracking-tight">Absensi Hari Ini Selesai</p>
                    <p class="mt-1 text-xs">
                        Masuk {{ $attendance->clock_in_at->format('H:i') }} · Pulang
                        {{ $attendance->clock_out_at->format('H:i') }}
                    </p>
                    <div class="mt-4">
                        <span class="{{ $attendance->statusBadgeClass($officeSetting) }}">
                            {{ $attendance->statusLabel($officeSetting) }}
                        </span>
                    </div>
                </div>
            @else
                {{-- Polish (2026-09-29, revisi dari audit tampilan absensi)
                     — sebelumnya jam berjalan + menu absen (mode, geo,
                     foto, tombol) numpuk jadi 1 kartu warna. Sekarang
                     dipisah 3 blok kayak yang diminta: (1) kartu warna
                     "Status Kehadiran" isinya CUMA status + jam berjalan,
                     (2) kartu putih "menu absensi" isinya mode/geo/foto/
                     tombol, (3) metric-grid Working Hours Today/This
                     Month di bawah (tetap posisinya, cuma teksnya
                     dibesarin — lihat komentar metric-grid). --}}
                <div class="app-status-card app-deco text-white" :class="hasClockIn ? 'bg-brand-green' : 'bg-brand-blue'">
                    <span class="app-status-pill">Status Kehadiran</span>
                    <p class="mt-4 text-[26px] leading-tight font-black tracking-tight"
                        x-text="hasClockIn ? 'Sedang Bekerja' : (({{ \Illuminate\Support\Js::from($canStartNewSession && $sessions->isNotEmpty()) }}) ? 'Mau Absen Sesi Baru?' : 'Belum Absen')">
                    </p>
                    @if ($attendance?->clock_in_at && !$attendance?->clock_out_at)
                        <p class="mt-1 text-xs text-white/70">Check In {{ $attendance->clock_in_at->format('H:i') }}
                        </p>
                    @endif

                    {{-- Jam berjalan (live, tick tiap detik di browser),
                         padanan `.clock-card` prototype. Dibesarin dari
                         44px -> 56px biar proporsinya kerasa kayak
                         prototype (`.clock{font-size:54px}`). --}}
                    <div x-data="liveClock()" class="mt-4 border-t border-white/20 pt-4">
                        <div class="app-clock" x-text="time">--:--:--</div>
                        <p class="mt-1 text-xs text-white/70">{{ now()->translatedFormat('l, d F Y') }}</p>
                    </div>
                </div>

                <div class="app-card mt-4">
                    <p class="app-label mb-4">Menu Absensi</p>

                    {{-- Pilihan mode, cuma sebelum absen masuk --}}
                    <div class="mode-toggle-wsm" x-show="!hasClockIn">
                        <button type="button" @click="mode = 'kantor'" class="mode-toggle-wsm-btn"
                            :class="mode === 'kantor' ? 'active' : ''">
                            <span aria-hidden="true">🏢</span> Kantor
                        </button>
                        <button type="button" @click="mode = 'wfh'" class="mode-toggle-wsm-btn"
                            :class="mode === 'wfh' ? 'active' : ''">
                            <span aria-hidden="true">🏠</span> WFH
                        </button>
                        <button type="button" @click="mode = 'lapangan'" class="mode-toggle-wsm-btn"
                            :class="mode === 'lapangan' ? 'active' : ''">
                            <span aria-hidden="true">🚗</span> Lapangan
                        </button>
                        <button type="button" @click="mode = 'gigs'" class="mode-toggle-wsm-btn"
                            :class="mode === 'gigs' ? 'active' : ''">
                            <span aria-hidden="true">🎤</span> Gigs
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-muted"
                        x-show="!hasClockIn && (mode === 'lapangan' || mode === 'gigs')">
                        Mode ini boleh absen masuk-pulang berkali-kali dalam sehari (per kunjungan/acara).
                    </p>
                    <input x-show="!hasClockIn" x-model="workContext" type="text"
                        placeholder="Catatan (opsional) — mis. nama project/lokasi" class="input-wsm mt-2.5!">

                    {{-- Polish (2026-09-28) — padanan `officeCheckinNotice()`
                         di prototype: peringatan kalau lokasi kantor belum
                         diset CEO/HR Admin, cuma muncul buat mode Kantor
                         sebelum check-in (WFO check-in ditolak server kalau
                         ini kejadian — lihat AttendanceController). --}}
                    @if (!$officeSetting->geo_attendance_enabled || !$officeSetting->latitude || !$officeSetting->longitude)
                        <div x-show="!hasClockIn && mode === 'kantor'"
                            class="mt-2.5 rounded-2xl border border-[#edd58b] bg-[#fff2c7] px-3.5 py-2.5 text-[10px] leading-relaxed text-[#6e5300]">
                            Lokasi kantor belum dikonfigurasi. WFO check-in akan diblok sampai CEO / HR Admin
                            menyimpan titik kantor.
                        </div>
                    @endif

                    {{-- Status geo + tombol test lokasi --}}
                    <div class="geo-status-wsm mt-3">
                        <div class="min-w-0">
                            <strong class="block text-xs text-ink">📍 Geo Tag</strong>
                            <span class="mt-0.5 block text-[11px] text-muted" x-show="!geo">
                                Lokasi direkam otomatis saat kamu absen.
                            </span>
                            <span class="mt-0.5 block text-[11px] text-muted" x-show="geo && mode === 'kantor'"
                                x-text="distance !== null ? distance + 'm dari kantor' + (withinRadius ? ' — dalam radius' : ' — DI LUAR RADIUS') : ''">
                            </span>
                            <span class="mt-0.5 block text-[11px] text-muted" x-show="geo && mode !== 'kantor'">
                                Lokasi kebaca (radius kantor tidak dicek untuk mode ini).
                            </span>
                        </div>
                        <button type="button" @click="testLocation()" :disabled="geoLoading"
                            class="btn-wsm-white flex-none py-2! text-[11px]!">
                            <span x-show="!geoLoading">Test Lokasi</span>
                            <span x-show="geoLoading">Mencari...</span>
                        </button>
                    </div>

                    {{-- Foto selfie opsional --}}
                    <div class="mt-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="grid h-14 w-14 flex-none place-items-center overflow-hidden rounded-2xl bg-[#ece7df] text-[10px] font-black text-muted">
                                <template x-if="photoDataUrl">
                                    <img :src="photoDataUrl" class="h-full w-full object-cover" alt="Preview selfie">
                                </template>
                                <template x-if="!photoDataUrl">
                                    <span>📷</span>
                                </template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <strong class="block text-xs text-ink">Foto Selfie (opsional)</strong>
                                <span class="mt-0.5 block text-[11px] text-muted">Langsung dari kamera, bukan dari
                                    galeri.</span>
                            </div>
                            <label class="btn-wsm-white flex-none py-2! text-[11px]!"
                                x-text="photoDataUrl ? 'Ganti' : 'Ambil Foto'">
                                <input x-ref="photoInput" @change="handlePhotoInput($event)" type="file"
                                    accept="image/*" capture="user" class="hidden">
                            </label>
                        </div>
                        <button type="button" x-show="photoDataUrl" @click="removePhoto()"
                            class="mt-2 text-[11px] font-extrabold text-[#a83d35]">
                            Hapus foto
                        </button>
                    </div>

                    {{-- Tombol utama --}}
                    <button type="button" x-show="!hasClockIn" @click="openConfirm('clockIn')" :disabled="geoLoading"
                        class="app-cta mt-5 bg-ink hover:bg-black">
                        Absen Masuk
                    </button>
                    <button type="button" x-show="hasClockIn" @click="openConfirm('clockOut')" :disabled="geoLoading"
                        class="app-cta mt-5 bg-brand-green hover:brightness-110">
                        Absen Pulang
                    </button>
                </div>
            @endif

            {{-- Modal konfirmasi: map + jarak + tombol konfirmasi --}}
            <div x-show="showModal" x-cloak
                class="fixed inset-0 z-50 grid place-items-end bg-black/40 p-0 sm:place-items-center sm:p-4"
                style="display:none">
                <div @click.outside="closeModal()"
                    class="max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-4xl bg-cream p-5 sm:rounded-4xl">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-lg font-black"
                            x-text="modalPurpose === 'test' ? 'Test Lokasi' : (modalPurpose === 'clockIn' ? 'Konfirmasi Absen Masuk' : 'Konfirmasi Absen Pulang')">
                        </h3>
                        <button type="button" @click="closeModal()"
                            class="grid h-9 w-9 place-items-center rounded-2xl bg-[#ece7dd]"><x-icon name="x"
                                class="h-4 w-4" /></button>
                    </div>

                    <div class="wsm-map" x-ref="mapEl"></div>

                    <div class="mt-3">
                        <template x-if="mode === 'kantor'">
                            <p class="text-xs"
                                :class="withinRadius === false ? 'text-[#a83d35] font-extrabold' : 'text-ink'">
                                <span x-text="distance"></span>m dari <span x-text="officeName"></span> —
                                <span
                                    x-text="withinRadius ? 'dalam radius ' + radiusMeters + 'm' : 'DI LUAR radius ' + radiusMeters + 'm'"></span>
                            </p>
                        </template>
                        <template x-if="mode !== 'kantor'">
                            <p class="text-xs text-ink">Radius kantor tidak dicek untuk mode ini, lokasi tetap
                                dicatat.</p>
                        </template>
                        <p class="mt-1 text-[11px] text-muted" x-show="withinRadius === false && mode === 'kantor'">
                            Tetap boleh absen, tapi bakal tercatat "di luar radius" di rekap Manajer/Owner.
                        </p>
                    </div>

                    <template x-if="modalPurpose !== 'test'">
                        <div class="mt-4 flex gap-2.5">
                            <button type="button" @click="closeModal()" class="btn-wsm-white flex-1">Batal</button>
                            <button type="button" @click="confirmSubmit()" :disabled="submitting"
                                class="btn-wsm-black flex-1">
                                <span x-show="!submitting">Ya, Absen Sekarang</span>
                                <span x-show="submitting">Menyimpan...</span>
                            </button>
                        </div>
                    </template>
                    <template x-if="modalPurpose === 'test'">
                        <button type="button" @click="closeModal()" class="btn-wsm-black mt-4 w-full">Tutup</button>
                    </template>
                </div>
            </div>
        </div>
    @endif

    {{-- Polish (2026-09-13, dari audit prototype v32) — "metric-grid",
         padanan 2 kartu kecil (Working Hours Today, This Month) yang
         ternyata belum ada sama sekali sebelumnya. Posisi PERSIS
         prototype: tepat setelah kartu absen, sebelum My KPI. Warna
         nyamain prototype (yellow-card untuk jam hari ini, green-card
         untuk hari hadir bulan ini) pakai class stat-wsm-* yang udah
         ada (dipakai juga di Payroll Overview Owner). Angka dibesarin
         (2026-09-29, revisi) dari text-2xl (24px) ke text-4xl bawaan
         stat-wsm-value (36px) — sebelumnya di-override lebih kecil,
         padahal prototype `.metric-card strong{font-size:38px}`. --}}
    <div class="grid grid-cols-2 gap-3">
        {{-- Fix (2026-09-15) — dulu statis, cuma ke-hitung sekali pas
             halaman di-render, jadi diam gak jalan selama "Sedang
             Bekerja" sampai di-refresh manual. Sekarang `x-data` nge-tick
             tiap detik dari `openClockInAt` (kalau ada sesi yang masih
             terbuka) ditambah `baseMinutes` (sesi yang udah checkout,
             fixed) — lihat `workingHoursToday()` di resources/js/attendance.js.
             Kalau gak ada sesi terbuka, angkanya statis kayak semula
             (gak ada yang perlu di-tick). --}}
        <div class="stat-wsm-yellow app-metric min-h-0! gap-5" x-data="workingHoursToday({
            baseMinutes: {{ \Illuminate\Support\Js::from($workedMinutesTodayBase) }},
            openClockInAt: {{ \Illuminate\Support\Js::from($openSessionClockInAt) }},
        })">
            <div class="flex items-start justify-between gap-2"><span class="stat-wsm-label">Working Hours
                    Today</span><span class="app-icon-bubble h-8! w-8!"><x-icon name="clock" class="h-4 w-4" /></span>
            </div>
            <div>
                <strong class="stat-wsm-value"><span
                        x-text="hoursLabel">{{ number_format($workedMinutesToday / 60, 1) }}</span><span
                        class="text-base">h</span></strong>
                <p class="stat-wsm-note mt-1">{{ $sessions->count() }} session</p>
            </div>
        </div>
        <div class="stat-wsm-green app-metric min-h-0! gap-5">
            <div class="flex items-start justify-between gap-2"><span class="stat-wsm-label">This Month</span><span
                    class="app-icon-bubble h-8! w-8!"><x-icon name="calendar" class="h-4 w-4" /></span></div>
            <div>
                <strong class="stat-wsm-value">{{ $daysPresentThisMonth }}</strong>
                <p class="stat-wsm-note mt-1">hari tercatat hadir</p>
            </div>
        </div>
    </div>

    {{-- App Mode quick win (2026-09-09) — kartu "My KPI", padanan
         employeeKpiMarkup di prototype. Lihat employee/_kpi.blade.php.
         Kelihatan kosong sampai Fase 10 (Owner input KPI tim) selesai —
         itu perilaku yang disengaja, bukan bug. --}}
    @include('employee._kpi')

    {{-- Fase 9 (2026-09-09) — "My Work Tracker", padanan
         employeeTasksMarkup di prototype. Posisi PERSIS prototype:
         tepat setelah My KPI, sebelum Team Moments di bawah (lewat
         memo di antaranya, karena memo emang bagian Home yang sudah
         ada dari Fase 8, prototype gak punya konsep "memo" terpisah
         di titik ini). Lihat employee/_work-tracker.blade.php. --}}
    @include('employee._work-tracker')

    {{-- Fase 9 (2026-09-09) — "Team Moments", padanan
         teamCelebrationMarkup di prototype. Posisi DIPINDAH ke sini
         (dulu sempat ditaruh sementara sebelum "Latest Attendance" di
         ronde 5, sebelum My Work Tracker ada) — sekarang PERSIS urutan
         prototype: My KPI -> My Work Tracker -> Team Moments -> Role
         Dashboard entry. Lihat employee/_team-moments.blade.php. --}}
    @include('employee._team-moments')

    {{-- 2026-09-26 -- entry point Team Overview (README #40), khusus manajer/owner. --}}
    @include('employee._team-overview')

    {{-- App Mode quick win (2026-09-09) — "Latest Attendance" langsung
         di Home (padanan historyCards(id,5) di prototype), lepas dari
         halaman Riwayat penuh (bottom-nav). Pakai partial yang sama
         dengan employee/attendance/history.blade.php. --}}
    <div class="employee-section">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="app-label">Latest Attendance</p>
            <a href="{{ route('employee.attendance.history') }}" class="btn-wsm-white py-2! px-3.5! text-[10px]!">
                Lihat semua
            </a>
        </div>

        @if ($latestAttendance->isEmpty())
            <div class="app-card text-center">
                <p class="text-xs text-muted">Belum ada riwayat.</p>
            </div>
        @else
            <div class="grid gap-3">
                @foreach ($latestAttendance as $row)
                    @include('employee.attendance._history-card', [
                        'row' => $row,
                        'setting' => $officeSetting,
                    ])
                @endforeach
            </div>
        @endif
    </div>
@endsection
