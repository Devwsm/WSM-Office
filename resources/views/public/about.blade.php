{{--
    public/about.blade.php — Tentang Kami (aksen kuning): gaya "editorial/cerita".
    Intro besar + fakta singkat, Visi sebagai kutipan lebar, Misi bernomor,
    perjalanan sebagai timeline vertikal.
--}}
@extends('layouts.public', ['title' => 'Tentang Kami', 'accent' => 'yellow'])
@php
    $about = config('public_site.about');
    $years = collect($about['timeline'])->pluck('year');
@endphp
@section('content')
    <section class="mx-auto max-w-5xl px-4 pb-14 pt-8 sm:px-6 sm:pb-20 sm:pt-12 lg:pt-16">
        <span class="pub-eyebrow wsm-rise" style="--d: 0ms">Tentang Kami</span>
        <h1 class="pub-title wsm-rise mt-6 max-w-4xl" style="--d: 120ms">Cerita di balik Whisnu Santika Musik.</h1>
        <div class="mt-10 grid gap-8 lg:grid-cols-[1.4fr_0.6fr]">
            <p class="pub-lead wsm-rise border-l-4 pl-5" style="--d: 240ms; border-color: var(--pa)">{{ $about['intro'] }}</p>
            <dl class="wsm-rise grid grid-cols-2 gap-4 lg:grid-cols-1" style="--d: 360ms">
                <div class="rounded-3xl p-5" style="background: var(--pa-soft)">
                    <dt class="text-[11px] font-black uppercase tracking-widest text-[#6b5a10]">Sejak</dt>
                    <dd class="mt-1 text-[34px] font-black leading-none tracking-tight">{{ $years->first() }}</dd>
                </div>
                <div class="rounded-3xl p-5" style="background: var(--pa-soft)">
                    <dt class="text-[11px] font-black uppercase tracking-widest text-[#6b5a10]">Tonggak penting</dt>
                    <dd class="mt-1 text-[34px] font-black leading-none tracking-tight">{{ $years->count() }}</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- VISI --}}
    <section class="px-4 py-16 sm:px-6 sm:py-24" style="background: var(--pa); color: var(--pa-fg)">
        <div class="mx-auto max-w-5xl" data-reveal>
            <span class="text-[11px] font-black uppercase tracking-[0.14em] opacity-80">Visi</span>
            <p class="pub-quote mt-5">&ldquo;{{ $about['vision'] }}&rdquo;</p>
        </div>
    </section>

    {{-- MISI --}}
    <section class="mx-auto max-w-5xl px-4 py-16 sm:px-6 sm:py-24">
        <h2 class="pub-section-title" data-reveal>Misi</h2>
        <ol class="mt-10 grid gap-x-12 gap-y-10 sm:grid-cols-2">
            @foreach ($about['mission'] as $item)
                <li class="flex gap-5" data-reveal data-reveal-delay="{{ ($loop->index % 2) * 120 }}">
                    <span class="pub-ghost-no flex-none"
                        style="-webkit-text-stroke-color: var(--pa)">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <p class="pt-2 text-[16px] leading-relaxed text-[#3a362f]">{{ $item }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- PERJALANAN --}}
    <section class="border-t border-line bg-paper px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-4xl">
            <div data-reveal>
                <h2 class="pub-section-title">Perjalanan Kami</h2>
                <p class="mt-3 max-w-xl text-[16px] text-muted">{{ $about['timeline_intro'] }}</p>
            </div>
            <div class="pub-timeline mt-12">
                @foreach ($about['timeline'] as $row)
                    <div class="pub-timeline-item" data-reveal data-reveal-delay="{{ ($loop->index % 3) * 80 }}">
                        <span class="inline-block rounded-full px-3 py-1 text-[13px] font-black"
                            style="background: var(--pa); color: var(--pa-fg)">{{ $row['year'] }}</span>
                        <p class="mt-2 text-[16px] leading-relaxed text-[#3a362f]">{{ $row['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
