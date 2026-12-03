{{--
    public/career-show.blade.php — detail lowongan (aksen lime, satu keluarga dengan Karir).
    Kiri: deskripsi & syarat. Kanan: formulir lamar (menempel saat scroll di layar lebar).
--}}
@extends('layouts.public', ['title' => $opening->title, 'accent' => 'lime'])
@section('content')
    <section class="px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-12" style="background: var(--pa-soft)">
        <div class="mx-auto max-w-5xl">
            <a href="{{ route('public.careers') }}"
                class="inline-flex items-center gap-2 text-xs font-extrabold text-[#4d4943] hover:text-ink">&larr; Kembali ke
                Karir</a>
            <div class="mt-6 flex flex-wrap items-center gap-2">
                <span class="badge-wsm-green">{{ $opening->employmentTypeLabel() }}</span>
                @if ($opening->division)
                    <span class="badge-wsm-gray">{{ $opening->division }}</span>
                @endif
            </div>
            <h1 class="pub-title mt-5 max-w-3xl" style="font-size: clamp(2.25rem, 7vw, 4rem)">{{ $opening->title }}</h1>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:items-start">
            <div class="grid gap-10">
                <div>
                    <h2 class="pub-label">Deskripsi Pekerjaan</h2>
                    <p class="mt-3 whitespace-pre-line border-l-4 pl-5 text-[16px] leading-relaxed text-[#3a362f]"
                        style="border-color: var(--pa)">{{ $opening->description }}</p>
                </div>
                @if ($opening->requirements)
                    <div>
                        <h2 class="pub-label">Kualifikasi / Syarat</h2>
                        <p class="mt-3 whitespace-pre-line border-l-4 pl-5 text-[16px] leading-relaxed text-[#3a362f]"
                            style="border-color: var(--pa)">{{ $opening->requirements }}</p>
                    </div>
                @endif
            </div>
            <div
                class="overflow-hidden rounded-wsm-lg border border-line bg-white shadow-[0_24px_50px_-34px_rgba(16,16,16,0.4)] lg:sticky lg:top-24">
                <div class="px-6 py-4" style="background: var(--pa); color: var(--pa-fg)">
                    <p class="text-lg font-black tracking-tight">Lamar Posisi Ini</p>
                    <p class="mt-0.5 text-xs font-semibold opacity-80">Tim kami akan menghubungi lewat email.</p>
                </div>
                <form method="POST" action="{{ route('public.careers.apply', $opening) }}" class="grid gap-4 p-6">
                    @csrf
                    <div>
                        <label class="pub-label">Nama Lengkap</label>
                        <input type="text" name="name" required value="{{ old('name') }}" class="pub-field">
                    </div>
                    <div>
                        <label class="pub-label">Email</label>
                        <input type="email" name="email" required value="{{ old('email') }}" class="pub-field">
                    </div>
                    <div>
                        <label class="pub-label">Telepon (opsional)</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="pub-field">
                    </div>
                    <div>
                        <label class="pub-label">Pesan / Motivasi (opsional)</label>
                        <textarea name="message" rows="5" class="pub-field">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="pub-submit">Kirim Lamaran</button>
                </form>
            </div>
        </div>
    </section>
@endsection
