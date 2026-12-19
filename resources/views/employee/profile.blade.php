{{--
    employee/profile.blade.php
    ---------------------------------------------------------------------
    Isi tab "Profile" di bottom-nav app-mobile: kartu member (identitas +
    foto), Security (ganti password lewat modal), dan Personal Colors.

    - Kartu member: foto diganti lewat tombol kamera di pojok avatar
        (upload langsung ke disk private, lihat ProfileController::updateAvatar).
        Warna kartu mengikuti warna "Primary" pribadi user.
    - Ganti password ada di MODAL yang dibuka dari kartu Security; modal
        otomatis terbuka lagi kalau validasi gagal atau password masih
        sementara (must_change_password).
    - Maskot Attendance (2026-12-19): unggah gambar sendiri untuk kartu absen Home; bawaan = maskot WSM.
    - Personal Colors: 7 warna tampilan pribadi (hanya App Mode milik user
        ini), pratinjau langsung sebelum disimpan.
    ---------------------------------------------------------------------
    2026-12-18 — App Mode v3: kartu member bergaya baru (navy + lingkaran dekor),
    ganti password lewat <x-sheet>, Personal Colors dengan baris warna halus.
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Profile', 'navActive' => 'profile'])

@section('content')
    @php
        $themeDefaults = \App\Models\User::THEME_DEFAULTS;
        $themeSaved = $user->themeColors();
        $colorsInit = collect($themeDefaults)
            ->mapWithKeys(fn($default, $key) => [$key => old($key, $themeSaved[$key])])
            ->all();
        $themeGroups = [
            'Tampilan' => [
                'background' => 'Latar halaman',
                'text' => 'Teks utama',
                'primary' => 'Warna utama',
            ],
            'Status' => [
                'success' => 'Selesai / sukses',
                'attention' => 'Perhatian',
                'danger' => 'Terlambat / bahaya',
                'leave' => 'Banner cuti',
            ],
        ];
        $memberId = 'WSM-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
        $passwordHasErrors = $errors->has('current_password') || $errors->has('password');
    @endphp

    <div>
        <h1 class="app-page-title">Profile</h1>
        <p class="app-page-sub">Kartu member, keamanan &amp; personal colors.</p>
    </div>

    <div class="app-split is-even">
        {{-- Kartu member. Latar = warna "Primary" user (bg-ink), jadi ikut tema pribadi. --}}
        <div x-data="{ tooBig: false }">
            <section class="app-member" aria-label="Kartu member {{ $user->name }}">
                <span class="pointer-events-none absolute -right-12 -top-14 h-44 w-44 rounded-full bg-white/10"></span>
                <span
                    class="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 rounded-full border-16 border-white/10"></span>

                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span
                            class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-brand-yellow text-[9px] font-black text-ink">WSM</span>
                        <span class="truncate text-[10px] font-extrabold uppercase tracking-[0.18em] text-white/70">Whisnu
                            Santika Musik</span>
                    </div>
                    <span
                        class="flex-none rounded-full border border-white/25 px-2.5 py-1 text-[9px] font-black uppercase tracking-widest text-white/80">Employee</span>
                </div>

                <div class="relative mt-6 flex items-center gap-4">
                    <div class="relative flex-none">
                        <x-avatar :user="$user"
                            class="h-20 w-20 rounded-3xl bg-brand-yellow! text-2xl text-ink! ring-2 ring-white/40" />
                        <form method="POST" action="{{ route('employee.profile.avatar.update') }}"
                            enctype="multipart/form-data">
                            @csrf
                            <label
                                class="absolute -bottom-1.5 -right-1.5 grid h-8 w-8 cursor-pointer place-items-center rounded-full border-2 border-ink bg-brand-yellow text-ink shadow transition hover:scale-110"
                                title="{{ $user->hasAvatar() ? 'Ganti foto' : 'Tambah foto' }}">
                                <x-icon name="camera" class="h-4 w-4" />
                                <span class="sr-only">{{ $user->hasAvatar() ? 'Ganti Foto' : 'Tambah Foto' }}</span>
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="hidden"
                                    @change="
                                    tooBig = $el.files[0] && $el.files[0].size > 2097152;
                                    if ($el.files[0] && !tooBig) { $el.form.submit(); }
                                ">
                            </label>
                        </form>
                    </div>
                    <div class="min-w-0">
                        <h3 class="truncate text-xl font-black leading-tight">{{ $user->name }}</h3>
                        <p class="mt-0.5 truncate text-xs font-semibold text-white/70">
                            {{ $user->job_title ?: $user->roleLabel() }}</p>
                        <span
                            class="mt-2 inline-flex rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-extrabold capitalize">{{ $user->roleLabel() }}</span>
                    </div>
                </div>

                <dl class="relative mt-6 grid grid-cols-2 gap-x-4 gap-y-3.5 rounded-2xl bg-white/10 p-4">
                    @if ($user->division)
                        <div class="min-w-0">
                            <dt class="text-[9px] font-extrabold uppercase tracking-widest text-white/50">Divisi</dt>
                            <dd class="mt-0.5 truncate text-[13px] font-bold">{{ $user->division }}</dd>
                        </div>
                    @endif
                    @if ($user->manager)
                        <div class="min-w-0">
                            <dt class="text-[9px] font-extrabold uppercase tracking-widest text-white/50">Atasan</dt>
                            <dd class="mt-0.5 truncate text-[13px] font-bold">{{ $user->manager->name }}</dd>
                        </div>
                    @endif
                    @if ($user->job_title)
                        <div class="min-w-0">
                            <dt class="text-[9px] font-extrabold uppercase tracking-widest text-white/50">Jabatan</dt>
                            <dd class="mt-0.5 truncate text-[13px] font-bold">{{ $user->job_title }}</dd>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <dt class="text-[9px] font-extrabold uppercase tracking-widest text-white/50">Sisa Cuti Tahunan</dt>
                        <dd class="mt-0.5 text-[13px] font-bold">{{ $user->remainingAnnualLeaveDays() }} hari</dd>
                    </div>
                    <div class="col-span-2 min-w-0">
                        <dt class="text-[9px] font-extrabold uppercase tracking-widest text-white/50">Email</dt>
                        <dd class="mt-0.5 truncate text-[13px] font-bold">{{ $user->email }}</dd>
                    </div>
                </dl>

                <div class="relative mt-4 flex items-center justify-between gap-3 text-[10px] font-bold text-white/60">
                    <span class="font-mono tracking-widest">{{ $memberId }}</span>
                    @if ($user->join_date)
                        <span>Bergabung {{ $user->join_date->translatedFormat('M Y') }}</span>
                    @endif
                </div>
            </section>

            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 px-1">
                <p class="text-[12px] text-muted">Ketuk ikon kamera untuk ganti foto. JPG, PNG, atau WebP, maksimal 2 MB.
                </p>
                @if ($user->hasAvatar())
                    <button type="submit" form="avatar-remove-form" class="text-[12px] font-extrabold text-brand-red">Hapus
                        Foto</button>
                @endif
            </div>
            <p x-show="tooBig" x-cloak class="mt-1 px-1 text-[12px] font-extrabold text-brand-red">Ukuran foto maksimal 2
                MB.
                Pilih foto yang lebih kecil.</p>
            @error('photo')
                <p class="mt-1 px-1 text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
            @enderror
            @if ($user->hasAvatar())
                <form id="avatar-remove-form" method="POST" action="{{ route('employee.profile.avatar.destroy') }}"
                    class="hidden" data-confirm="Foto profil kamu akan dihapus dan diganti inisial."
                    data-confirm-title="Hapus foto?" data-confirm-button="Ya, hapus" data-confirm-danger="1">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>

        <div class="grid content-start gap-4">
            @if ($user->must_change_password)
                <div class="app-card app-alert">
                    <p class="text-sm font-extrabold">Ganti password dulu</p>
                    <p class="mt-1 text-xs">
                        Password kamu masih sementara (hasil reset atau password awal akun). Isi "Password Saat Ini" dengan
                        password sementara itu, lalu buat password baru. Halaman lain baru bisa dibuka setelah ini selesai.
                    </p>
                </div>
            @endif

            {{-- Security — tombol pembuka modal ganti password. `open` mulai true kalau
        server baru saja menolak isian (error harus tetap kelihatan) atau
        password masih sementara. --}}
            <div class="app-card" x-data="{ open: {{ $passwordHasErrors || $user->must_change_password ? 'true' : 'false' }} }" @keydown.escape.window="open = false">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="app-card-title text-base!">Security</p>
                        <p class="mt-0.5 text-xs text-muted">Minimal 8 karakter. Kamu tetap login setelah ganti password.
                        </p>
                    </div>
                    <button type="button" @click="open = true" class="btn-wsm-black flex-none px-4! py-2.5! text-xs!">Ganti
                        Password</button>
                </div>

                <x-sheet show="open" sheet-id="password-modal-title" eyebrow="Security" title="Ganti Password"
                    sub="Minimal 8 karakter dan harus berbeda dari password saat ini." size="sm">
                    <form method="POST" action="{{ route('employee.profile.password') }}" class="grid gap-3.5"
                        x-effect="if (open) $nextTick(() => $refs.current && $refs.current.focus())">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="field-label-wsm mb-1.5">Password Saat Ini</label>
                            <input type="password" name="current_password" x-ref="current" autocomplete="current-password"
                                class="input-wsm" required>
                            @error('current_password')
                                <p class="mt-1 text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="field-label-wsm mb-1.5">Password Baru</label>
                            <input type="password" name="password" autocomplete="new-password" class="input-wsm" required
                                minlength="8">
                            @error('password')
                                <p class="mt-1 text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="field-label-wsm mb-1.5">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" autocomplete="new-password"
                                class="input-wsm" required minlength="8">
                        </div>
                        <div class="mt-1 grid grid-cols-2 gap-2">
                            <button type="button" @click="open = false" class="btn-wsm-white">Batal</button>
                            <button type="submit" class="btn-wsm-black">Simpan Password</button>
                        </div>
                    </form>
                </x-sheet>
            </div>

            {{-- Maskot Attendance — gambar di kartu absen Home. Bawaan = maskot WSM (5 pose sesuai jam);
                unggahan sendiri menggantikannya sampai dikembalikan ke bawaan. Upload langsung
                tersimpan (tanpa tombol simpan), pola yang sama dengan foto profil. --}}
            <div class="app-card" x-data="{ tooBig: false }">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 flex-none place-items-center rounded-2xl bg-brand-lime">
                        <x-icon name="camera" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="app-card-title text-base!">Maskot Attendance</p>
                        <p class="mt-0.5 text-xs text-muted">Gambar yang tampil di kartu absen Home.</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <div class="grid min-h-36 min-w-36 flex-none place-items-center rounded-3xl bg-(--app-soft) p-3">
                        @include('employee._mascot', ['user' => $user])
                    </div>
                    <div class="grid min-w-0 flex-1 gap-2">
                        <p class="text-[12px] text-muted">
                            {{ $user->hasMascot() ? 'Kamu memakai maskot buatan sendiri.' : 'Sekarang memakai maskot bawaan WSM (berganti pose sesuai jam).' }}
                            PNG atau WebP transparan paling cocok. JPG, PNG, atau WebP, maksimal 2 MB.
                        </p>
                        <form method="POST" action="{{ route('employee.profile.mascot.update') }}"
                            enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <label class="app-btn is-sm cursor-pointer">
                                <x-icon name="camera" class="h-3.5 w-3.5" />
                                {{ $user->hasMascot() ? 'Ganti Maskot' : 'Upload Maskot' }}
                                <input type="file" name="mascot" accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    @change="
                                        tooBig = $el.files[0] && $el.files[0].size > 2097152;
                                        if ($el.files[0] && !tooBig) { $el.form.submit(); }
                                    ">
                            </label>
                            @if ($user->hasMascot())
                                <button type="submit" form="mascot-remove-form"
                                    class="app-btn is-sm is-ghost text-brand-red!">Kembalikan ke Bawaan</button>
                            @endif
                        </form>
                        <p x-show="tooBig" x-cloak class="text-[12px] font-extrabold text-brand-red">Ukuran maskot
                            maksimal 2 MB. Pilih gambar yang lebih kecil.</p>
                        @error('mascot')
                            <p class="text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($user->hasMascot())
                    <form id="mascot-remove-form" method="POST" action="{{ route('employee.profile.mascot.destroy') }}"
                        class="hidden" data-confirm="Maskot buatan kamu dihapus dan diganti maskot bawaan WSM."
                        data-confirm-title="Kembalikan ke bawaan?" data-confirm-button="Ya, kembalikan">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>

        </div>
    </div>

    {{-- Personal Colors. Teks hex & swatch saling sinkron; halaman ini ikut berubah
        langsung (pratinjau), tapi baru tersimpan setelah "Simpan Warna".
        "Reset" menghapus warna tersimpan dan mengembalikan bawaan WSM. --}}
    <div class="app-card" x-data="personalColors({
        colors: @js($colorsInit),
        template: @js($user->appTemplate()),
        presets: @js(\App\Models\User::THEME_PRESETS),
        templates: @js(collect(\App\Models\User::TEMPLATES)->map(fn($tpl) => ['dark' => $tpl['dark']])->all()),
    })">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-2xl bg-brand-yellow">
                <x-icon name="palette" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="app-card-title text-base!">Personal Colors</p>
                <p class="mt-0.5 text-xs text-muted">Ubah tampilan aplikasi khusus untuk kamu.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('employee.profile.theme.update') }}" class="mt-5 grid gap-5">
            @csrf
            @method('PATCH')

            {{-- Template tampilan: Candy Bento (Office Manager) atau Klasik WSM (lama) --}}
            <input type="hidden" name="template" :value="template">
            <fieldset class="grid gap-2.5">
                <legend class="mb-0.5 text-[11px] font-extrabold uppercase tracking-widest text-muted">Template</legend>
                <div class="grid gap-2.5 sm:grid-cols-2">
                    @foreach (\App\Models\User::TEMPLATES as $tplKey => $tpl)
                        <button type="button" @click="pick('{{ $tplKey }}')" class="app-tpl"
                            :class="template === '{{ $tplKey }}' ? 'is-on' : ''"
                            :aria-pressed="template === '{{ $tplKey }}' ? 'true' : 'false'">
                            <span class="app-tpl-swatches" aria-hidden="true">
                                @foreach (['background', 'primary', 'success', 'attention', 'danger'] as $swatch)
                                    <i style="background: {{ \App\Models\User::THEME_PRESETS[$tplKey][$swatch] }}"></i>
                                @endforeach
                            </span>
                            <span>
                                <strong class="block text-[14px] font-extrabold">{{ $tpl['label'] }}</strong>
                                <span class="text-[12px] text-muted">{{ $tpl['note'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </fieldset>

            {{-- Pratinjau --}}
            <div class="rounded-[20px] border-[1.5px] border-ink p-4 transition-colors"
                :style="`background:${colors.background};color:${colors.text}`">
                <p class="text-[10px] font-extrabold uppercase tracking-widest opacity-60">Pratinjau</p>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[10px] font-black">
                    <span class="rounded-full px-3 py-1.5"
                        :style="`background:${colors.primary};color:${onInk(colors.primary)}`">Utama</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]"
                        :style="`background:${colors.success}`">Selesai</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]" :style="`background:${colors.attention}`">Follow
                        Up</span>
                    <span class="rounded-full px-3 py-1.5 text-white"
                        :style="`background:${colors.danger}`">Terlambat</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]" :style="`background:${colors.leave}`">Cuti</span>
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($themeGroups as $groupLabel => $fields)
                    <fieldset class="grid gap-2.5">
                        <legend class="mb-0.5 text-[10px] font-extrabold uppercase tracking-widest text-muted">
                            {{ $groupLabel }}</legend>
                        @foreach ($fields as $key => $label)
                            <div>
                                <div class="app-color-row">
                                    <label class="app-swatch"
                                        :style="`background:${valid(colors.{{ $key }}) ? colors.{{ $key }} : '#ffffff'}`">
                                        <span class="sr-only">Pilih warna {{ $label }}</span>
                                        <input type="color" x-model="colors.{{ $key }}"
                                            class="absolute -inset-2 h-14 w-14 cursor-pointer opacity-0">
                                    </label>
                                    <span
                                        class="min-w-0 flex-1 truncate text-[13px] font-extrabold">{{ $label }}</span>
                                    <input type="text" name="{{ $key }}"
                                        x-model="colors.{{ $key }}" maxlength="7" spellcheck="false"
                                        autocomplete="off" required aria-label="Kode hex {{ $label }}"
                                        class="app-hex">
                                </div>
                                @error($key)
                                    <p class="mt-1 px-1 text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>

            <div class="grid grid-cols-[1fr_auto] gap-2 md:max-w-md">
                <button type="submit" class="btn-wsm-black">Simpan Warna</button>
                <button type="submit" form="theme-reset-form" class="btn-wsm-white">Reset</button>
            </div>
        </form>
        <form id="theme-reset-form" method="POST" action="{{ route('employee.profile.theme.reset') }}" class="hidden"
            data-confirm="Warna tampilan kamu dikembalikan ke bawaan WSM." data-confirm-title="Reset warna?"
            data-confirm-button="Ya, reset">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
