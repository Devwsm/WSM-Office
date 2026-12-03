{{--
    public/home.blade.php — Beranda (aksen biru): gaya "poster panggung".
    Hero stiker bertumpuk, ticker, statistik sebaris, album + piringan hitam,
    sorotan geser samping, rilisan sebagai daftar putar, lalu CTA.
    Hook tes: data-reveal, data-countup, tanpa <img>.
--}}
@extends('layouts.public', ['title' => 'Beranda', 'accent' => 'blue'])

@php
    $site = config('public_site');
    $artist = $site['artist'];
    $album = $site['album'];
    $ticker = collect($artist['genres'])
        ->merge(collect($site['releases'])->pluck('title'))
        ->push($album['title'])
        ->values();
@endphp

@section('content')
    {{-- HERO --}}
    <section class="mx-auto max-w-6xl px-4 pb-14 pt-8 sm:px-6 sm:pb-20 sm:pt-12 lg:pt-16">
        <div class="grid gap-12 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
            <div>
                <span class="pub-eyebrow wsm-rise" style="--d: 0ms">Whisnu Santika Musik</span>
                <h1 class="pub-title wsm-rise mt-6" style="--d: 120ms">{{ $landing['headline'] }}</h1>
                <p class="pub-lead wsm-rise mt-6 max-w-lg" style="--d: 240ms">{{ $landing['tagline'] }}</p>
                <div class="wsm-rise mt-9 flex flex-wrap gap-3" style="--d: 360ms">
                    <a href="{{ $album['url'] }}" target="_blank" rel="noopener noreferrer" class="btn-wsm-black">
                        Dengarkan {{ $album['title'] }}
                    </a>
                    <a href="{{ route('public.about') }}" class="btn-wsm-white">Tentang Kami</a>
                </div>
            </div>
            <div class="pub-stage">
                @foreach ($landing['cards'] as $card)
                    <div class="wsm-rise" style="--d: {{ 200 + $loop->index * 120 }}ms">
                        <div class="pub-sticker flex min-h-32 flex-col justify-between sm:min-h-40"
                            style="background-color: {{ $card['color'] }}; color: {{ $card['text'] }}">
                            <span class="stat-wsm-label">{{ $card['label'] }}</span>
                            <strong
                                class="text-[24px] font-black leading-none tracking-tight sm:text-[34px]">{{ $card['title'] }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- TICKER --}}
    <div class="pub-marquee" aria-hidden="true">
        <div class="pub-marquee-track">
            @foreach ($ticker->concat($ticker) as $word)
                <span>{{ $word }}</span>
            @endforeach
        </div>
    </div>

    {{-- ARTIS + STATISTIK --}}
    <section class="bg-ink px-4 py-16 text-white sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl" data-reveal>
            <span class="text-[11px] font-black uppercase tracking-[0.14em] text-brand-lime">{{ $artist['role'] }}</span>
            <h2 class="mt-4 text-[40px] font-black leading-[0.95] tracking-tight sm:text-[64px] lg:text-[84px]">
                {{ $artist['name'] }}
                <span class="pub-outline block text-white/90">{{ $artist['title'] }}</span>
            </h2>
            <div class="mt-8 grid gap-8 lg:grid-cols-[1.1fr_0.9fr]">
                <p class="max-w-xl text-[16px] leading-relaxed text-white/75">{{ $artist['summary'] }}</p>
                <div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($artist['genres'] as $genre)
                            <span class="wsm-chip-dark" data-reveal
                                data-reveal-delay="{{ $loop->index * 80 }}">{{ $genre }}</span>
                        @endforeach
                    </div>
                    <a href="{{ $artist['official_site'] }}" target="_blank" rel="noopener noreferrer"
                        class="wsm-link-arrow mt-6 inline-flex items-center gap-2 text-sm font-extrabold text-white">
                        Profil resmi di whisnusantika.com <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
            <div class="pub-stats mt-12 border-t border-white/15 pt-10">
                @foreach ($site['stats'] as $stat)
                    <div data-reveal data-reveal-delay="{{ $loop->index * 140 }}">
                        <div class="text-[44px] font-black leading-none tracking-tight text-brand-lime sm:text-[56px]">
                            <span data-countup="{{ $stat['value'] }}"
                                data-decimals="{{ $stat['decimals'] }}">{{ number_format($stat['value'], $stat['decimals'], '.', '') }}</span>{{ $stat['suffix'] }}
                        </div>
                        <div class="mt-2 text-xs font-extrabold uppercase tracking-wide text-white/60">{{ $stat['label'] }}
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-6 text-[11px] text-white/45">{{ $site['stats_note'] }}</p>
        </div>
    </section>

    {{-- ALBUM --}}
    <section class="bg-brand-blue px-4 py-16 text-white sm:px-6 sm:py-24">
        <div class="wsm-album mx-auto grid max-w-6xl gap-12 lg:grid-cols-[1fr_auto] lg:items-center" data-reveal>
            <div>
                <span
                    class="inline-flex items-center rounded-full bg-white/15 px-3.5 py-1.5 text-[10px] font-black uppercase tracking-widest">{{ $album['badge'] }}</span>
                <h2 class="mt-5 text-[44px] font-black leading-[0.95] tracking-tight sm:text-[72px]">{{ $album['title'] }}
                </h2>
                <p class="mt-5 max-w-xl text-[16px] leading-relaxed text-white/85">{{ $album['text'] }}</p>
                <p class="mt-8 text-[11px] font-black uppercase tracking-widest text-white/65">Kolaborasi vokal</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($album['collaborators'] as $name)
                        <span class="wsm-chip-light" data-reveal
                            data-reveal-delay="{{ $loop->index * 70 }}">{{ $name }}</span>
                    @endforeach
                </div>
                <a href="{{ $album['url'] }}" target="_blank" rel="noopener noreferrer"
                    class="mt-9 inline-flex items-center justify-center rounded-full bg-white px-6 py-3.5 text-sm font-extrabold text-brand-blue transition-transform duration-500 ease-in-out hover:-translate-y-0.5">
                    Buka Map of Feelings
                </a>
            </div>
            <div class="mx-auto hidden lg:block" aria-hidden="true">
                <div class="pub-vinyl"></div>
            </div>
        </div>
    </section>

    {{-- SOROTAN: geser samping --}}
    <section class="mx-auto max-w-6xl overflow-hidden px-4 py-16 sm:px-6 sm:py-24">
        <div data-reveal>
            <h2 class="pub-section-title">Sorotan perjalanan</h2>
            <p class="mt-3 max-w-xl text-[16px] text-muted">
                Aktif sebagai DJ sejak 2012 dan produser sejak 2017, kini tampil di panggung dalam dan luar negeri.
            </p>
        </div>
        <div class="pub-scroller mt-8">
            @foreach ($site['highlights'] as $item)
                <div class="wsm-lift flex min-h-64 flex-col justify-between rounded-wsm-lg p-6"
                    style="background-color: {{ $item['color'] }}; color: {{ \App\Models\OfficeSetting::readableTextOn($item['color']) }}">
                    <span class="stat-wsm-label">{{ $item['label'] }}</span>
                    <div>
                        <strong class="text-[26px] font-black leading-tight tracking-tight">{{ $item['title'] }}</strong>
                        <p class="mt-3 text-[14px] leading-relaxed opacity-90">{{ $item['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- RILISAN: daftar putar --}}
    <section class="border-y border-line bg-paper px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-4xl">
            <div data-reveal>
                <h2 class="pub-section-title">Rilisan pilihan</h2>
                <p class="mt-3 max-w-xl text-[16px] text-muted">Beberapa karya yang bisa langsung didengarkan di platform
                    musik favoritmu.</p>
            </div>
            <div class="mt-8" data-reveal>
                @foreach ($site['releases'] as $release)
                    @php $color = $site['release_colors'][$loop->index % count($site['release_colors'])]; @endphp
                    <a href="{{ $release['url'] }}" target="_blank" rel="noopener noreferrer" class="pub-track group">
                        <span class="pub-track-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="min-w-0">
                            <strong class="block text-[18px] font-black leading-tight tracking-tight sm:text-[22px]">
                                <i class="pub-track-dot"
                                    style="background-color: {{ $color }}"></i>{{ $release['title'] }}
                            </strong>
                            <span class="mt-1 block text-[13px] text-muted">{{ $release['artists'] }}</span>
                        </span>
                        <span class="flex items-center gap-3 text-[12px] font-extrabold">
                            <span class="hidden text-muted sm:inline">{{ $release['year'] ?? 'Single' }}</span>
                            <span class="inline-flex items-center gap-1.5"><span
                                    class="hidden sm:inline">Dengarkan</span><span class="sr-only sm:hidden">Dengarkan
                                    {{ $release['title'] }}</span> <span aria-hidden="true"
                                    class="wsm-link-arrow-glyph">→</span></span>
                        </span>
                    </a>
                @endforeach
            </div>
            <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2" data-reveal>
                <span class="text-xs font-extrabold text-muted">Ikuti Whisnu:</span>
                @foreach ($site['socials'] as $social)
                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer"
                        class="text-xs font-extrabold text-ink underline-offset-4 hover:underline">{{ $social['label'] }}</a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- YANG KAMI KERJAKAN --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
        <div data-reveal>
            <h2 class="pub-section-title">Yang kami kerjakan</h2>
            <p class="mt-3 max-w-xl text-[16px] text-muted">Tim di balik karya Whisnu Santika — detail lengkap ada di
                halaman Layanan.</p>
        </div>
        <div class="mt-10 grid gap-8 sm:grid-cols-3">
            @foreach ($site['work'] as $item)
                <div class="border-t-2 border-ink pt-5" data-reveal data-reveal-delay="{{ $loop->index * 120 }}">
                    <span class="pub-ghost-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-3 text-xl font-black tracking-tight">{{ $item['title'] }}</h3>
                    <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ $item['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- CTA --}}
    <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-24">
        <div class="rounded-wsm-xl bg-ink px-6 py-12 text-center text-white sm:px-10 sm:py-16" data-reveal>
            <h2 class="text-[30px] font-black leading-tight tracking-tight sm:text-[44px]">Mau gabung dengan tim kami?</h2>
            <p class="mx-auto mt-4 max-w-md text-[15px] text-white/70">Lihat posisi yang sedang kami buka dan jadi bagian
                dari WSM.</p>
            <a href="{{ route('public.careers') }}" class="btn-wsm-blue mt-8 inline-flex">Lihat Lowongan</a>
        </div>
    </section>
@endsection
