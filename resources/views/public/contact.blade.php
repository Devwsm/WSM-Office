{{--
    public/contact.blade.php — Kontak (aksen koral): gaya "percakapan".
    Satu cangkang dua panel: kiri gelap berisi kanal (alamat/telepon/email bila
    diisi, situs resmi, media sosial), kanan formulir. Field & route tidak berubah.
--}}
@extends('layouts.public', ['title' => 'Kontak', 'accent' => 'coral'])
@php
    $site = config('public_site');
    $contactCards = collect([
        'Alamat' => $site['contact']['address'] ?? null,
        'Telepon' => $site['contact']['phone'] ?? null,
        'Email' => $site['contact']['email'] ?? null,
    ])->filter(fn($value) => filled($value));
@endphp
@section('content')
    <section class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 sm:pb-24 sm:pt-12 lg:pt-16">
        <span class="pub-eyebrow wsm-rise" style="--d: 0ms">Kontak</span>
        <h1 class="pub-title wsm-rise mt-6 max-w-4xl" style="--d: 120ms">Ada pertanyaan? Hubungi kami.</h1>

        <div class="pub-contact-shell wsm-rise mt-12" style="--d: 260ms">
            <div class="bg-ink p-7 text-white sm:p-10">
                <p class="text-[11px] font-black uppercase tracking-[0.14em]" style="color: var(--pa)">Cara menghubungi</p>
                <div class="mt-4">
                    @foreach ($contactCards as $label => $value)
                        <div class="border-b border-white/15 py-4">
                            <p class="text-[11px] font-black uppercase tracking-widest text-white/55">{{ $label }}
                            </p>
                            <p class="mt-1 text-[16px] font-bold wrap-break-word">{{ $value }}</p>
                        </div>
                    @endforeach
                    <a href="{{ $site['artist']['official_site'] }}" target="_blank" rel="noopener noreferrer"
                        class="pub-channel">
                        <span>
                            <span class="block text-[11px] font-black uppercase tracking-widest text-white/55">Situs
                                Resmi</span>
                            <span class="mt-1 block text-[18px] font-black">whisnusantika.com</span>
                        </span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
                <p class="mt-8 text-[11px] font-black uppercase tracking-[0.14em] text-white/55">Media Sosial</p>
                <div class="mt-2">
                    @foreach ($site['socials'] as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="pub-channel">
                            <span class="text-[18px] font-black">{{ $social['label'] }}</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="p-7 sm:p-10" style="background: var(--pa-soft)">
                <h2 class="text-[26px] font-black leading-tight tracking-tight">Kirim pesan</h2>
                <p class="mt-1 text-[14px] text-[#5e5951]">Tulis singkat saja, tim kami akan membaca pesanmu.</p>
                <form method="POST" action="{{ route('public.contact.store') }}" class="mt-6 grid gap-4">
                    @csrf
                    <div>
                        <label for="contact-name" class="pub-label">Nama</label>
                        <input id="contact-name" type="text" name="name" required maxlength="150" autocomplete="name"
                            value="{{ old('name') }}" class="pub-field">
                    </div>
                    <div>
                        <label for="contact-email" class="pub-label">Email</label>
                        <input id="contact-email" type="email" name="email" required maxlength="150"
                            autocomplete="email" value="{{ old('email') }}" class="pub-field">
                    </div>
                    <div>
                        <label for="contact-message" class="pub-label">Pesan</label>
                        <textarea id="contact-message" name="message" required rows="5" maxlength="2000" class="pub-field">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="pub-submit">Kirim Pesan</button>
                </form>
            </div>
        </div>
    </section>
@endsection
