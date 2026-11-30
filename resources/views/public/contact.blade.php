{{--
    public/contact.blade.php — Kontak
    ---------------------------------------------------------------------
    Form kirim ke PageController@storeContact — validasi jalan, pesan
    tersimpan ke tabel `contact_messages` (susulan Fase 1, 2026-09-13)
    dan ditinjau Owner lewat Owner\ContactMessageController. Belum kirim
    notifikasi email — Owner masih perlu buka dashboard buat lihat
    pesan baru.

    2026-11-30 — alamat/telepon/email dibaca dari config/public_site.php
    ('contact'); yang kosong disembunyikan, bukan lagi teks placeholder.
    ---------------------------------------------------------------------
--}}
@extends('layouts.public', ['title' => 'Kontak'])

@php
    $site = config('public_site');
    $contactCards = collect([
        'Alamat' => $site['contact']['address'] ?? null,
        'Telepon' => $site['contact']['phone'] ?? null,
        'Email' => $site['contact']['email'] ?? null,
    ])->filter(fn($value) => filled($value));
@endphp

@section('content')
    <section class="mx-auto max-w-4xl px-4 pb-12 pt-10 sm:px-6 sm:pb-16 sm:pt-14 lg:pt-20">
        <span class="badge-wsm-blue">Kontak</span>
        <h1 class="mt-5 text-[30px] font-black leading-[1.02] tracking-tight sm:text-[40px] lg:text-[52px]">
            Ada pertanyaan? Hubungi kami.
        </h1>

        <div class="mt-10 grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <div class="grid gap-3.5">
                @foreach ($contactCards as $label => $value)
                    <div class="card-wsm-white">
                        <p class="field-label-wsm">{{ $label }}</p>
                        <p class="mt-1.5 wrap-break-word text-sm text-muted">{{ $value }}</p>
                    </div>
                @endforeach
                <div class="card-wsm-white">
                    <p class="field-label-wsm">Situs Resmi</p>
                    <p class="mt-1.5 text-sm">
                        <a href="{{ $site['artist']['official_site'] }}" target="_blank" rel="noopener noreferrer"
                            class="font-extrabold underline underline-offset-2">whisnusantika.com</a>
                    </p>
                </div>
                <div class="card-wsm-white">
                    <p class="field-label-wsm">Media Sosial</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($site['socials'] as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer"
                                class="btn-wsm-white text-xs">{{ $social['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card-wsm">
                <form method="POST" action="{{ route('public.contact.store') }}" class="grid gap-4">
                    @csrf
                    <div class="grid gap-1.5">
                        <label for="contact-name" class="field-label-wsm">Nama</label>
                        <input id="contact-name" type="text" name="name" required maxlength="150" autocomplete="name"
                            value="{{ old('name') }}" class="input-wsm">
                    </div>
                    <div class="grid gap-1.5">
                        <label for="contact-email" class="field-label-wsm">Email</label>
                        <input id="contact-email" type="email" name="email" required maxlength="150"
                            autocomplete="email" value="{{ old('email') }}" class="input-wsm">
                    </div>
                    <div class="grid gap-1.5">
                        <label for="contact-message" class="field-label-wsm">Pesan</label>
                        <textarea id="contact-message" name="message" required rows="5" maxlength="2000" class="input-wsm">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="btn-wsm-black w-full">Kirim Pesan</button>
                </form>
            </div>
        </div>
    </section>
@endsection
