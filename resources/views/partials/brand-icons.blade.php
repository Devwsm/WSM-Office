{{--
    partials/brand-icons.blade.php
    ---------------------------------------------------------------------
    2026-11-30 — Favicon & ikon aplikasi WSM Office System. Satu sumber
    untuk semua layout (public, app, employee, error, login, locked).
    File gambarnya ada di public/aset/ (+ public/favicon.ico di root,
    karena browser lama otomatis meminta /favicon.ico). Kalau ikon diganti,
    cukup ganti file di public/aset/ — tag di sini tidak perlu diubah.
    ---------------------------------------------------------------------
--}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/svg+xml" href="{{ asset('aset/favicon.svg') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('aset/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('aset/favicon-16.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('aset/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('aset/site.webmanifest') }}">
<meta name="theme-color" content="#f2efe7">
