{{--
    public/careers.blade.php — Karir (aksen lime): gaya "papan lowongan".
    Pita ink dengan hitungan posisi, tiket lowongan, dan langkah melamar.
    Lowongan dibatasi ke status published oleh PageController.
--}}
@extends('layouts.public', ['title' => 'Karir', 'accent' => 'lime'])
@section('content')
    <section class="bg-ink px-4 pb-14 pt-8 text-white sm:px-6 sm:pb-20 sm:pt-12 lg:pt-16">
        <div class="mx-auto grid max-w-5xl gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
            <div>
                <span
                    class="inline-flex items-center rounded-full px-3.5 py-1.5 text-[11px] font-black uppercase tracking-widest wsm-rise"
                    style="--d: 0ms; background: var(--pa); color: var(--pa-fg)">Karir</span>
                <h1 class="pub-title wsm-rise mt-6" style="--d: 120ms">Gabung dengan <span style="color: var(--pa)">tim
                        WSM.</span></h1>
                <p class="wsm-rise mt-6 max-w-xl text-[18px] leading-relaxed text-white/75" style="--d: 240ms">Posisi yang
                    sedang kami buka akan muncul di sini.</p>
            </div>
            <div class="wsm-rise rounded-wsm-lg px-7 py-5 text-center"
                style="--d: 360ms; background: var(--pa); color: var(--pa-fg)">
                <div class="text-[56px] font-black leading-none tracking-tight">{{ $openings->count() }}</div>
                <div class="mt-1 text-[11px] font-black uppercase tracking-widest">Posisi dibuka</div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-5xl px-4 py-14 sm:px-6 sm:py-20">
        @if ($openings->isEmpty())
            <div class="pub-empty" data-reveal>
                <p class="text-[22px] font-black tracking-tight">Belum ada lowongan yang dibuka</p>
                <p class="mx-auto mt-3 max-w-sm text-[15px] leading-relaxed text-muted">
                    Cek lagi nanti, atau hubungi kami lewat halaman Kontak kalau kamu tertarik
                    gabung dengan tim WSM.
                </p>
                <a href="{{ route('public.contact') }}" class="btn-wsm-black mt-7 inline-flex">Hubungi Kami</a>
            </div>
        @else
            <div class="grid gap-4">
                @foreach ($openings as $opening)
                    <a href="{{ route('public.careers.show', $opening) }}" class="pub-ticket" data-reveal
                        data-reveal-delay="{{ ($loop->index % 4) * 80 }}">
                        <div class="min-w-0">
                            <p class="text-[20px] font-black tracking-tight">{{ $opening->title }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="badge-wsm-green">{{ $opening->employmentTypeLabel() }}</span>
                                @if ($opening->division)
                                    <span class="badge-wsm-gray">{{ $opening->division }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="flex items-center gap-3 text-[12px] font-extrabold">
                            Lihat Detail &amp; Lamar
                            <span class="pub-arrow" aria-hidden="true">→</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-16" data-reveal>
            <h2 class="pub-section-title">Cara melamar</h2>
            <ol class="mt-8 grid gap-6 sm:grid-cols-3">
                @foreach (['Pilih posisi' => 'Buka lowongan yang cocok dan baca deskripsi serta kualifikasinya.', 'Isi formulir' => 'Kirim data diri dan pesan singkat langsung dari halaman lowongan.', 'Tunggu kabar' => 'Tim kami menghubungi lewat email kalau lolos ke tahap berikutnya.'] as $step => $text)
                    <li class="rounded-3xl p-5" style="background: var(--pa-soft)">
                        <span class="grid h-9 w-9 place-items-center rounded-full text-sm font-black"
                            style="background: var(--pa); color: var(--pa-fg)">{{ $loop->iteration }}</span>
                        <p class="mt-4 text-[17px] font-black tracking-tight">{{ $step }}</p>
                        <p class="mt-1 text-[14px] leading-relaxed text-[#4d4943]">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endsection
