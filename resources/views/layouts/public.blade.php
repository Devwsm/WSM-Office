{{--
    layouts/public.blade.php
    ---------------------------------------------------------------------
    Layout untuk halaman publik (Fase 1): Beranda, Tentang Kami, Layanan,
    Karir, Kontak — semua tanpa login. Header atas dibikin minimal
    (cuma brand mark), navigasi utamanya ada di floating pill nav yang
    nempel di tengah-bawah layar (mirip pola bottom-nav internal tool,
    tapi versi horizontal untuk marketing site).

    2026-11-30 — situs publik sekarang murni informasi: tombol "Masuk"
    dihapus dari navigasi, dan popup "uji coba" tidak lagi dipasang di
    sini. Karyawan masuk lewat alamat langsung /login (route `login`
    tetap ada, halaman login-nya sendiri yang memuat popup bila perlu).
    ---------------------------------------------------------------------
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('partials.brand-icons')
    @include('partials.og-meta', [
        'ogTitle' => ($title ?? 'WSM Office System') . ' — Whisnu Santika Musik',
        'ogDescription' =>
            'Profil Whisnu Santika Musik (WSM): rilisan, layanan, karir, dan kontak tim di balik karya Whisnu Santika.',
        'ogImagePath' => 'aset/og-wsm-public.jpg',
        'ogImageAlt' => 'Whisnu Santika Musik — Musik, karya, dan tim di baliknya',
        'ogSiteName' => 'Whisnu Santika Musik',
    ])
    <title>{{ $title ?? 'WSM Office System' }} — Whisnu Santika Musik</title>
    {{-- Penanda JS: animasi masuk (data-reveal) cuma menyembunyikan elemen kalau JS jalan. --}}
    <script>
        document.documentElement.classList.add('js')
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    // Satu warna aksen per halaman (Public Site v2): [aksen, teks di atas aksen, tint lembut].
    $accentMap = [
        'blue' => ['#3558f4', '#ffffff', '#e8edff'],
        'yellow' => ['#deb92e', '#2b2100', '#fff3c6'],
        'green' => ['#27c84d', '#06260f', '#e3f8e9'],
        'lime' => ['#b4ef4b', '#13220d', '#f0fbd4'],
        'coral' => ['#f16c61', '#2e0b08', '#ffe7e4'],
    ];
    [$pa, $paFg, $paSoft] = $accentMap[$accent ?? 'blue'] ?? $accentMap['blue'];
@endphp

<body class="bg-cream text-ink antialiased"
    style="--pa: {{ $pa }}; --pa-fg: {{ $paFg }}; --pa-soft: {{ $paSoft }}">
    @include('partials.flash-data')

    @php
        $navItems = [
            ['route' => 'public.home', 'label' => 'Beranda'],
            ['route' => 'public.about', 'label' => 'Tentang Kami'],
            ['route' => 'public.services', 'label' => 'Layanan'],
            ['route' => 'public.careers', 'label' => 'Karir'],
            ['route' => 'public.contact', 'label' => 'Kontak'],
        ];
    @endphp

    <header class="relative z-20 px-4 py-4 sm:px-6">
        <a href="{{ route('public.home') }}" class="pub-header">
            <div class="grid h-10 w-10 place-items-center rounded-full bg-ink text-[10px] font-black text-white">
                WSM
            </div>
            <span class="text-sm font-black tracking-tight">Whisnu Santika Musik</span>
            <i class="pub-header-dot" aria-hidden="true"></i>
        </a>
    </header>

    <main class="overflow-x-clip pb-32">
        @yield('content')
    </main>

    <footer class="border-t-4 px-4 pb-28 pt-10 sm:px-6" style="border-color: var(--pa)">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5">
                <div class="grid h-9 w-9 place-items-center rounded-xl bg-ink text-[9px] font-black text-white">
                    WSM
                </div>
                <span class="text-xs font-extrabold text-muted">
                    © {{ now()->year }} Whisnu Santika Musik. Semua hak dilindungi.
                </span>
            </div>
            <nav class="flex flex-wrap gap-4 text-xs font-extrabold text-muted">
                <a href="{{ route('public.about') }}" class="hover:text-ink">Tentang Kami</a>
                <a href="{{ route('public.careers') }}" class="hover:text-ink">Karir</a>
                <a href="{{ route('public.contact') }}" class="hover:text-ink">Kontak</a>
            </nav>
        </div>
    </footer>

    <nav class="floating-nav-wsm" aria-label="Navigasi utama">
        @foreach ($navItems as $item)
            <a href="{{ route($item['route']) }}"
                class="floating-nav-wsm-item {{ request()->routeIs($item['route']) ? 'active' : '' }}"
                @if (request()->routeIs($item['route'])) aria-current="page" @endif>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</body>

</html>
