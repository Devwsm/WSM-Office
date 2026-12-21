{{--
    layouts/employee.blade.php
    ---------------------------------------------------------------------
    Layout Karyawan & Manajer — App Mode v3 (2026-12-18), gaya "Candy
    Bento" mengikuti demo WOS_Candy_Bento_V3_1: header ringkas dengan
    wordmark W.O.S., kartu pastel bergaris navy, popup bottom-sheet, dan
    bottom nav pill lemon dengan tombol "+" di tengah (membuka popup
    absen). Semua gaya ada di resources/css/app.css (blok "App Mode v3",
    dipicu class `app-mode` di <body>).

    Opsi saat @extends:
    - title      judul tab browser
    - navActive  home | riwayat | pengajuan | profile
    - wide       true = lebar maksimum lebih besar di tablet/desktop
                 (Home, My Work Tracker, Kalender Bersama)
    ---------------------------------------------------------------------
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('partials.brand-icons')
    {{-- Dibutuhkan fetch() auto mark-read Inbox modal di bawah. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'WSM' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Warna badge (Done/Follow Up/Overdue) kini memakai variabel tema di
        app.css (blok App Mode v3), jadi Personal Colors otomatis berlaku
        tanpa <style> tambahan di sini. --}}
</head>

<body
    class="app-mode tpl-{{ auth()->user()?->appTemplate() ?? \App\Models\User::DEFAULT_TEMPLATE }}{{ auth()->user()?->isDarkTemplate() ? ' tpl-dark' : '' }} bg-cream text-ink antialiased"
    @if (auth()->user()?->hasCustomTheme()) style="{{ auth()->user()->themeStyle() }}" @endif>
    @include('partials.flash-data')

    {{-- Popup informasi preview (README Bab 4.2 no. 8): Sambutan + Peringatan
        preview, tampil sekali per login. DIBUNGKUS @unless must_change_password
        — user yang masih wajib ganti password dialihkan ke halaman Profile
        (EnsurePasswordChanged), jadi popup ditunda biar gak numpuk. --}}
    @unless (auth()->user()?->must_change_password)
        @include('partials.entry-popups', ['door' => 'app'])
    @endunless

    <div class="employee-app-shell min-h-dvh">
        <div class="employee-app-container mx-auto w-full px-3 sm:px-5 lg:px-6 {{ !empty($wide) ? 'is-wide' : '' }}">
            {{-- `inboxOpened`: flag one-way — begitu Inbox dibuka sekali, badge unread
                disembunyikan instan (Alpine) SEKALIGUS fetch() menandai semua memo yang
                kelihatan sebagai sudah dibaca (Memo::markAllReadFor()), supaya kunjungan
                berikutnya juga tanpa badge. Mulai `true` kalau memang sudah 0 unread. --}}
            <div x-data="{ inboxOpen: false, inboxOpened: {{ ($inboxUnreadCount ?? 0) === 0 ? 'true' : 'false' }} }">
                <header class="employee-app-header">
                    <div class="employee-header-main flex items-center justify-between gap-3">
                        <a href="{{ route('employee.home') }}" class="app-brand"
                            aria-label="W.O.S. — ke Home">w.o.s<i>.</i></a>

                        <div class="employee-header-actions flex flex-none items-center gap-1.5 sm:gap-2">
                            @if (auth()->user()->canViewModule('people'))
                                <a href="{{ route('attendance.recap.index') }}"
                                    class="employee-header-link app-headlink is-solid">
                                    <span class="employee-header-link-label">Kelola Tim</span>
                                    <span class="employee-header-link-short" aria-hidden="true">Tim</span>
                                </a>
                            @endif
                            @if (auth()->user()->hasAnyDashboardAccess())
                                <a href="{{ route('dashboard.index') }}" class="employee-header-link app-headlink">
                                    <span class="employee-header-link-label">Dashboard</span>
                                    <span class="employee-header-link-short" aria-hidden="true">Menu</span>
                                </a>
                            @endif
                            <button type="button" aria-label="Inbox"
                                @click="inboxOpen = true; if (!inboxOpened) {
                                    inboxOpened = true;
                                    fetch('{{ route('employee.memo.markAllRead') }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                            'Accept': 'application/json',
                                        },
                                    });
                                }"
                                class="app-iconbtn relative">
                                <x-icon name="inbox" class="h-[1.15rem] w-[1.15rem]" />
                                @if ($inboxUnreadCount ?? 0)
                                    <span x-show="!inboxOpened" x-cloak
                                        class="app-badge-dot">{{ $inboxUnreadCount > 9 ? '9+' : $inboxUnreadCount }}</span>
                                @endif
                            </button>
                            <form method="POST" action="{{ route('logout') }}"
                                data-confirm="Kamu akan keluar dari akun ini." data-confirm-title="Keluar akun?"
                                data-confirm-button="Ya, keluar">
                                @csrf
                                <button type="submit" aria-label="Keluar" class="app-iconbtn">
                                    <x-icon name="log-out" class="h-[1.15rem] w-[1.15rem]" />
                                </button>
                            </form>
                            <a href="{{ route('employee.profile.index') }}" aria-label="Profil saya" class="flex-none">
                                <x-avatar :user="auth()->user()"
                                    class="h-10 w-10 rounded-full border-[1.5px] border-ink bg-brand-green! text-sm font-black text-ink! transition hover:scale-105" />
                            </a>
                        </div>
                    </div>
                </header>

                {{-- Inbox — padanan `openEmployeeInboxV19`. Read otomatis begitu popup dibuka
                    (fetch di tombol Inbox + Memo::markAllReadFor()); "Hide" tetap manual. --}}
                <x-sheet show="inboxOpen" eyebrow="Employee Inbox" title="Inbox"
                    sub="Memo, reminder, dan MoM yang dikirim ke kamu.">
                    <div class="grid gap-2.5">
                        @forelse ($inboxMemos ?? [] as $memo)
                            @php
                                $isRead = $memo->isReadBy(auth()->user());
                                $isMom = $memo->type === 'mom';
                            @endphp
                            <article class="rounded-[20px] p-3.5 {{ $isRead ? 'bg-(--app-soft)' : 'bg-paper' }}"
                                style="border: {{ $isRead ? '1px solid color-mix(in srgb, var(--color-ink) 12%, transparent)' : '1.5px solid var(--color-ink)' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-extrabold uppercase tracking-wide text-muted">
                                            {{ $isMom ? 'MoM / Meeting' : 'Memo' }}
                                        </div>
                                        <h4 class="text-sm font-extrabold leading-snug">{{ $memo->title }}</h4>
                                    </div>
                                    <span
                                        class="app-pill flex-none {{ $isRead ? '' : 'is-lemon' }} !px-2.5 !py-0.5 !text-[10px]">
                                        {{ $isRead ? 'Read' : 'Unread' }}
                                    </span>
                                </div>
                                <p class="mt-1.5 whitespace-pre-line text-[13px] leading-relaxed">{{ $memo->content }}
                                </p>
                                @if ($isMom && $memo->meeting_date)
                                    <p class="mt-1 text-[11px] text-muted">
                                        Meeting {{ $memo->meeting_date->translatedFormat('d M Y') }}
                                        @if ($memo->attendees)
                                            · {{ $memo->attendees }}
                                        @endif
                                    </p>
                                @endif
                                <p class="mt-1.5 text-[11px] text-muted">
                                    From {{ $memo->creator?->name ?? 'Management' }} ·
                                    {{ $memo->created_at->translatedFormat('d M, H:i') }}
                                </p>
                                {{-- Tombol "Mark Read/Unread" manual dicabut: semua memo otomatis
                                    ke-mark read begitu Inbox dibuka. "Hide" tetap ada. --}}
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <form method="POST" action="{{ route('employee.memo.toggleHidden', $memo) }}">
                                        @csrf
                                        <button type="submit" class="app-btn is-sm">Hide</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-2xl bg-(--app-soft) p-4 text-center text-sm text-muted">Inbox kosong.</p>
                        @endforelse
                    </div>
                </x-sheet>
            </div>

            <main class="app-stack">
                @yield('content')
            </main>
        </div>

        <nav class="bottom-nav-wsm" aria-label="Menu utama">
            <a href="{{ route('employee.home') }}"
                class="bottom-nav-wsm-item {{ ($navActive ?? '') === 'home' ? 'active' : '' }}">
                <x-icon name="home" class="h-5 w-5" /><em class="not-italic">Home</em>
            </a>
            <a href="{{ route('employee.attendance.history') }}"
                class="bottom-nav-wsm-item {{ ($navActive ?? '') === 'riwayat' ? 'active' : '' }}">
                <x-icon name="history" class="h-5 w-5" /><em class="not-italic">Riwayat</em>
            </a>
            {{-- Tombol "+" membuka popup absen. Di Home langsung membuka popup (event
                `open-attendance`, didengar widget absen); di halaman lain mengarah ke
                Home dengan ?absen=1 supaya popup terbuka otomatis. --}}
            <a href="{{ route('employee.home', ['absen' => 1]) }}" aria-label="Absen"
                onclick="if (window.__wosAttendanceReady) { event.preventDefault(); window.dispatchEvent(new CustomEvent('open-attendance')); }"
                class="bottom-nav-wsm-item center">
                <x-icon name="plus" class="h-6 w-6 stroke-[2.5]" />
            </a>
            <a href="{{ route('employee.leave.index') }}"
                class="bottom-nav-wsm-item {{ ($navActive ?? '') === 'pengajuan' ? 'active' : '' }}">
                <x-icon name="send" class="h-5 w-5" /><em class="not-italic">Request</em>
            </a>
            <a href="{{ route('employee.profile.index') }}"
                class="bottom-nav-wsm-item {{ ($navActive ?? '') === 'profile' ? 'active' : '' }}">
                <x-icon name="user" class="h-5 w-5" /><em class="not-italic">Profile</em>
            </a>
        </nav>
    </div>

    {{-- Heartbeat Monitor Login (hanya kirim saat ada interaksi). --}}
    @include('partials.presence-heartbeat')
</body>

</html>
