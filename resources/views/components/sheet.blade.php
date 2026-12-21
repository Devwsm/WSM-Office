{{--
    components/sheet.blade.php
    ---------------------------------------------------------------------
    Popup gaya App Mode v3: bottom-sheet di HP, dialog di tengah di layar
    >= 640px. Dibuka/ditutup oleh variabel Alpine milik pembungkusnya.

    Pakai:
        <div x-data="{ open: false }">
            <button @click="open = true">Buka</button>
            <x-sheet show="open" title="Judul" eyebrow="Label kecil" sub="Keterangan">
                ...isi...
            </x-sheet>
        </div>

    Props:
    - show       ekspresi Alpine boleh-tampil (mis. `open`)
    - title      judul statis; `titleExpr` (ekspresi Alpine) kalau judulnya dinamis
    - eyebrow    label kecil di atas judul (opsional)
    - sub        keterangan di bawah judul (opsional)
    - size       sm | md | lg (lebar maksimum)
    - close      ekspresi penutup; default `{show} = false`
    - sheetId    id elemen judul (opsional, default acak)
    Popup dipindah ke <body> (x-teleport) supaya selalu menutupi layar penuh.
    Di dalam kartu yang beranimasi / memakai `container-type`, `fixed` mengacu
    ke kartu itu sehingga popup tampil terpotong. Scope Alpine & $refs tetap jalan.
    Elemen popup memakai `fixed inset-0`, jadi kunci-scroll halaman
    (resources/js/scroll-lock.js) otomatis aktif saat popup tampil.
    ---------------------------------------------------------------------
--}}
@props([
    'show',
    'title' => '',
    'titleExpr' => null,
    'eyebrow' => null,
    'sub' => null,
    'size' => 'md',
    'close' => null,
    'sheetId' => null,
])
@php
    $closeExpr = $close ?: $show . ' = false';
    $sheetId = $sheetId ?: 'sheet-' . \Illuminate\Support\Str::random(6);
@endphp
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak x-transition.opacity.duration.200ms
        class="app-sheet-backdrop fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="{{ $sheetId }}"
        @keydown.escape.window="{{ $show }} && ({{ $closeExpr }})"
        @pageshow.window="$event.persisted && ({{ $closeExpr }})">
        <div @click.outside="{{ $closeExpr }}" class="app-sheet is-{{ $size }}">
            <span class="app-sheet-grip" aria-hidden="true"></span>
            <div class="app-sheet-head">
                <div class="min-w-0">
                    @if ($eyebrow)
                        <p class="app-sheet-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <h3 id="{{ $sheetId }}" class="app-sheet-title"
                        @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>
                        {{ $title }}</h3>
                    @if ($sub)
                        <p class="app-sheet-sub">{{ $sub }}</p>
                    @endif
                </div>
                <button type="button" @click="{{ $closeExpr }}" aria-label="Tutup" class="app-iconbtn">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>
            {{ $slot }}
        </div>
    </div>
</template>
