{{--
    partials/og-meta.blade.php
    ---------------------------------------------------------------------
    2026-11-30 — Open Graph & Twitter Card (pratinjau saat tautan dibagikan
    ke WhatsApp, Telegram, Slack, dll). Gambar: public/aset/og-wsm-office.jpg
    (1200x630). Pakai: @include('partials.og-meta', ['ogTitle' => '...',
    'ogDescription' => '...']) — keduanya opsional.
    ---------------------------------------------------------------------
--}}
@php
    $ogTitle = $ogTitle ?? 'WSM Office System — Whisnu Santika Musik';
    $ogDescription =
        $ogDescription ??
        'WSM Office System — sistem internal Whisnu Santika Musik untuk absensi, work control, dan operasional tim.';
    $ogImage = asset('aset/og-wsm-office.jpg');
@endphp
<meta name="description" content="{{ $ogDescription }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="WSM Office System">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="WSM Office System — Whisnu Santika Musik">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
