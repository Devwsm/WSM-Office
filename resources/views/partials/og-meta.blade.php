{{--
    partials/og-meta.blade.php
    ---------------------------------------------------------------------
    2026-11-30 — Open Graph & Twitter Card (pratinjau saat tautan dibagikan
    ke WhatsApp, Telegram, Slack, LinkedIn, dll). Ada DUA gambar (1200x630)
    di public/aset/ (2026-12-03):
      - og-wsm-public.jpg  → halaman publik (informasi: Beranda, Tentang, dst.)
      - og-wsm-office.jpg  → sistem internal (login & /dashboard; /dashboard
        mengalihkan ke /login sehingga pratinjaunya memakai gambar ini).
    Pakai: @include('partials.og-meta', ['ogTitle' => '...',
    'ogDescription' => '...', 'ogImagePath' => 'aset/og-wsm-public.jpg',
    'ogImageAlt' => '...', 'ogSiteName' => '...']) — semuanya opsional.
    ---------------------------------------------------------------------
--}}
@php
    $ogTitle = $ogTitle ?? 'WSM Office System — Whisnu Santika Musik';
    $ogDescription =
        $ogDescription ??
        'WSM Office System — sistem internal Whisnu Santika Musik untuk absensi, work control, dan operasional tim.';
    $ogImage = asset($ogImagePath ?? 'aset/og-wsm-office.jpg');
    $ogImageAlt = $ogImageAlt ?? 'WSM Office System — Whisnu Santika Musik';
    $ogSiteName = $ogSiteName ?? 'WSM Office System';
@endphp
<meta name="description" content="{{ $ogDescription }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $ogSiteName }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $ogImageAlt }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<meta name="twitter:image:alt" content="{{ $ogImageAlt }}">
