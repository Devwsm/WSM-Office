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
    ])
    <title>{{ $title ?? 'WSM Office System' }} — Whisnu Santika Musik</title>
    {{-- Penanda JS: animasi masuk (data-reveal) cuma menyembunyikan elemen kalau JS jalan. --}}
    <script>
        document.documentElement.classList.add('js')
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-cream text-ink antialiased">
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

    <header class="sticky top-0 z-20 px-4 py-4 sm:px-6">
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5">
            <div class="grid h-10 w-10 place-items-center rounded-2xl bg-ink text-[10px] font-black text-white">
                WSM
            </div>
            <span class="hidden text-sm font-black tracking-tight sm:inline">Whisnu Santika Musik</span>
        </a>
    </header>

    <main class="pb-32">
        @yield('content')
    </main>

    <footer class="border-t border-line px-4 pb-28 pt-10 sm:px-6">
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
