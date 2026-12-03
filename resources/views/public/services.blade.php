{{--
    public/services.blade.php — Layanan (aksen hijau): gaya "katalog/indeks".
    Pita hijau penuh + alur langkah, lalu daftar bernomor besar bergaris tegas.
--}}
@extends('layouts.public', ['title' => 'Layanan', 'accent' => 'green'])
@php($services = config('public_site.services'))
@section('content')
    <section class="px-4 pb-14 pt-8 sm:px-6 sm:pb-20 sm:pt-12 lg:pt-16" style="background: var(--pa); color: var(--pa-fg)">
        <div class="mx-auto max-w-5xl">
            <span
                class="inline-flex items-center rounded-full bg-black/10 px-3.5 py-1.5 text-[11px] font-black uppercase tracking-widest wsm-rise"
                style="--d: 0ms">Layanan</span>
            <h1 class="pub-title wsm-rise mt-6 max-w-3xl" style="--d: 120ms">Apa yang kami kerjakan.</h1>
            <p class="wsm-rise mt-6 max-w-2xl text-[18px] leading-relaxed" style="--d: 240ms">{{ $services['intro'] }}</p>
            <div class="pub-steps wsm-rise mt-8" style="--d: 360ms" aria-label="Alur layanan">
                @foreach ($services['items'] as $item)
                    <span class="pub-step"><span class="pub-step-no">{{ $loop->iteration }}</span>{{ $item['tag'] }}</span>
                    @unless ($loop->last)
                        <span aria-hidden="true" class="font-black">→</span>
                    @endunless
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4 py-14 sm:px-6 sm:py-20">
        <div class="border-b-2 border-ink">
            @foreach ($services['items'] as $item)
                <article class="pub-service" data-reveal data-reveal-delay="{{ $loop->index * 80 }}">
                    <span class="pub-service-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <h2 class="text-[26px] font-black tracking-tight sm:text-[32px]">{{ $item['title'] }}</h2>
                        <p class="mt-3 max-w-2xl text-[16px] leading-relaxed text-[#4d4943]">{{ $item['text'] }}</p>
                    </div>
                    <span class="badge-wsm-{{ $item['badge'] }} justify-self-start">{{ $item['tag'] }}</span>
                </article>
            @endforeach
        </div>
        <div class="mt-14 flex flex-wrap items-center justify-between gap-5 rounded-4xl p-7 sm:p-9"
            style="background: var(--pa-soft)" data-reveal>
            <p class="max-w-md text-[20px] font-black leading-tight tracking-tight">Punya ide atau kebutuhan kolaborasi?
                Ceritakan ke kami.</p>
            <a href="{{ route('public.contact') }}" class="btn-wsm-black">Hubungi Kami</a>
        </div>
    </section>
@endsection
