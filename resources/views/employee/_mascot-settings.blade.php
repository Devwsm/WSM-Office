{{--
    employee/_mascot-settings.blade.php
    ---------------------------------------------------------------------
    Kartu "Maskot Attendance" di Profile. Maskot di kartu absen Home berganti
    5 mood menurut jam WIB; di sini tiap mood punya kartunya sendiri: pratinjau
    (bawaan WSM atau gambar sendiri), nama + jam tampilnya, tombol Upload/Ganti,
    dan tombol kembalikan ke bawaan. Upload langsung tersimpan begitu file dipilih
    (tanpa tombol simpan), pola yang sama dengan foto profil. Mood yang sedang
    tampil sekarang diberi tanda "Sekarang".

    Route: employee.profile.mascot.{update,destroy,reset} (lihat routes/web.php).
    Setiap mood punya error bag sendiri (`mascot_{mood}`, UpdateMascotRequest).
    Props: $user.
    ---------------------------------------------------------------------
--}}
@php
    $nowMood = \App\Models\User::mascotMoodAt();
    $anyCustom = $user->hasMascot();
@endphp
<div class="app-card app-mood-card">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="app-card-title text-base!">Maskot Attendance</p>
            <p class="mt-0.5 text-[12.5px] leading-relaxed text-muted">Maskot di kartu absen Home berganti pose sesuai
                jam
                kerja (WIB). Ganti tiap pose dengan gambarmu, atau pakai bawaan WSM.</p>
        </div>
        <span
            class="app-pill flex-none">{{ collect(\App\Models\User::MASCOT_MOODS)->keys()->filter(fn($k) => $user->hasMascot($k))->count() }}/{{ count(\App\Models\User::MASCOT_MOODS) }}
            kustom</span>
    </div>

    {{-- Rundown: urutan pose sepanjang hari, yang sedang tampil disorot. --}}
    <ol class="app-rundown" aria-label="Urutan pose hari ini">
        @foreach (\App\Models\User::MASCOT_MOODS as $key => $mood)
            <li class="{{ $key === $nowMood ? 'is-now' : '' }}"
                @if ($key === $nowMood) aria-current="true" @endif>
                <i></i>
                <strong>{{ $mood['label'] }}</strong>
                <span>{{ $mood['time'] }}</span>
            </li>
        @endforeach
    </ol>

    <div class="app-mood-grid mt-4">
        @foreach (\App\Models\User::MASCOT_MOODS as $key => $mood)
            @php
                $custom = $user->hasMascot($key);
                $bag = $errors->getBag('mascot_' . $key);
            @endphp
            <article class="app-mood-tile {{ $key === $nowMood ? 'is-now' : '' }}" x-data="{ tooBig: false, busy: false }">
                <div class="app-mood-preview">
                    @if ($custom)
                        <img src="{{ $user->mascotUrl($key) }}" alt="Maskot {{ $mood['label'] }} buatan kamu"
                            loading="lazy">
                    @else
                        <span class="mood-figure is-static" role="img"
                            aria-label="Maskot bawaan {{ $mood['label'] }}"
                            style="--mood-url: url('{{ asset('aset/wos-mood.webp') }}'); --frame-ratio: {{ $mood['w'] }}/545; --frame-size: {{ round((2048 / $mood['w']) * 100, 3) }}%; --frame-x: {{ round(($mood['x'] / (2048 - $mood['w'])) * 100, 3) }}%"></span>
                    @endif
                    <span
                        class="app-pill app-mood-badge {{ $custom ? 'is-mint' : '' }}">{{ $custom ? 'Kustom' : 'Bawaan' }}</span>
                    @if ($key === $nowMood)
                        <span class="app-mood-now"><span class="app-dot is-live"></span>Sekarang</span>
                    @endif
                </div>

                <div class="app-mood-meta">
                    <strong>{{ $mood['label'] }}</strong>
                    <span>{{ $mood['time'] }}</span>
                </div>

                <form method="POST" action="{{ route('employee.profile.mascot.update', $key) }}"
                    enctype="multipart/form-data" class="app-mood-actions" x-ref="form">
                    @csrf
                    <label class="app-btn is-sm is-block relative cursor-pointer overflow-hidden"
                        :class="busy ? 'opacity-60' : ''">
                        <x-icon name="camera" class="h-3.5 w-3.5" />
                        <span
                            x-text="busy ? 'Mengunggah...' : '{{ $custom ? 'Ganti' : 'Upload' }}'">{{ $custom ? 'Ganti' : 'Upload' }}</span>
                        <input type="file" name="mascot" accept="image/jpeg,image/png,image/webp" class="sr-only"
                            aria-label="{{ $custom ? 'Ganti' : 'Upload' }} maskot {{ $mood['label'] }}"
                            @change="const f = $event.target.files[0]; tooBig = !!f && f.size > 2 * 1024 * 1024; if (f && !tooBig) { busy = true; $refs.form.requestSubmit(); }">
                    </label>
                    @if ($custom)
                        <button type="submit" form="mascot-reset-{{ $key }}"
                            class="app-btn app-mood-reset is-sm" title="Kembalikan {{ $mood['label'] }} ke bawaan"
                            aria-label="Kembalikan {{ $mood['label'] }} ke bawaan">
                            <x-icon name="undo" class="h-3.5 w-3.5" />
                        </button>
                    @endif
                </form>

                <p x-show="tooBig" x-cloak class="app-mood-error">Maksimal 2 MB. Pilih gambar yang lebih kecil.</p>
                @if ($bag->has('mascot'))
                    <p class="app-mood-error">{{ $bag->first('mascot') }}</p>
                @endif
            </article>

            @if ($custom)
                <form id="mascot-reset-{{ $key }}" method="POST"
                    action="{{ route('employee.profile.mascot.destroy', $key) }}" class="hidden"
                    data-confirm="Gambar buatanmu untuk &quot;{{ $mood['label'] }}&quot; dihapus dan diganti maskot bawaan WSM."
                    data-confirm-title="Kembalikan ke bawaan?" data-confirm-button="Ya, kembalikan">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        @endforeach

        {{-- Kartu keenam: panduan gambar + tombol kembalikan semua --}}
        <aside class="app-mood-tile is-info">
            <div class="flex items-center gap-2 text-[13px] font-extrabold">
                <x-icon name="star" class="h-4 w-4" /> Tips gambar
            </div>
            <ul class="app-mood-tips">
                <li>PNG atau WebP transparan paling cocok.</li>
                <li>JPG, PNG, atau WebP, maksimal 2 MB, minimal 80×80 piksel.</li>
                <li>Pose berganti otomatis sesuai jam WIB; yang belum diganti memakai bawaan WSM.</li>
            </ul>
            @if ($anyCustom)
                <form method="POST" action="{{ route('employee.profile.mascot.reset') }}" class="mt-auto"
                    data-confirm="Semua gambar maskot buatanmu dihapus dan kembali ke maskot bawaan WSM."
                    data-confirm-title="Kembalikan semua ke bawaan?" data-confirm-button="Ya, kembalikan semua">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="app-btn is-sm is-block">Kembalikan semua ke bawaan</button>
                </form>
            @endif
        </aside>
    </div>

</div>
