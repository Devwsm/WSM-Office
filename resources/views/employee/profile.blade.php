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
    - Personal Colors: 7 warna tampilan pribadi (hanya App Mode milik user
        ini), pratinjau langsung sebelum disimpan.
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

    <div class="employee-section-head mb-5">
        <h2 class="text-[30px] font-black leading-none tracking-tight">Profile</h2>
        <p class="mt-1.5 text-xs text-muted">Kartu member dan keamanan akun kamu.</p>
    </div>

    {{-- Kartu member. Latar = warna "Primary" user (bg-ink), jadi ikut tema pribadi. --}}
    <div class="mb-2" x-data="{ tooBig: false }">
        <section
            class="relative overflow-hidden rounded-wsm-lg bg-ink p-5 text-white shadow-[0_18px_40px_rgba(16,16,16,0.22)]"
            aria-label="Kartu member {{ $user->name }}">
            <span
                class="pointer-events-none absolute -right-12 -top-14 h-44 w-44 rounded-full bg-brand-blue/45 blur-3xl"></span>
            <span
                class="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-brand-green/30 blur-3xl"></span>

            <div class="relative flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span
                        class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-white text-[9px] font-black text-ink">WSM</span>
                    <span class="truncate text-[10px] font-extrabold uppercase tracking-[0.18em] text-white/70">Whisnu
                        Santika Musik</span>
                </div>
                <span
                    class="flex-none rounded-full border border-white/25 px-2.5 py-1 text-[9px] font-black uppercase tracking-widest text-white/80">Employee</span>
            </div>

            <div class="relative mt-6 flex items-center gap-4">
                <div class="relative flex-none">
                    <x-avatar :user="$user" class="h-20 w-20 rounded-3xl bg-white/15! text-2xl ring-2 ring-white/30" />
                    <form method="POST" action="{{ route('employee.profile.avatar.update') }}"
                        enctype="multipart/form-data">
                        @csrf
                        <label
                            class="absolute -bottom-1.5 -right-1.5 grid h-8 w-8 cursor-pointer place-items-center rounded-full border-2 border-ink bg-white text-ink shadow"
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

            <dl class="relative mt-6 grid grid-cols-2 gap-x-4 gap-y-3.5 rounded-2xl bg-white/10 p-4 backdrop-blur-sm">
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

        <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 px-1">
            <p class="text-[11px] text-muted">Ketuk ikon kamera untuk ganti foto. JPG, PNG, atau WebP, maksimal 2 MB.</p>
            @if ($user->hasAvatar())
                <button type="submit" form="avatar-remove-form" class="text-[11px] font-extrabold text-[#a83d35]">Hapus
                    Foto</button>
            @endif
        </div>
        <p x-show="tooBig" x-cloak class="mt-1 px-1 text-[11px] font-extrabold text-[#a83d35]">Ukuran foto maksimal 2 MB.
            Pilih foto yang lebih kecil.</p>
        @error('photo')
            <p class="mt-1 px-1 text-[11px] font-extrabold text-[#a83d35]">{{ $message }}</p>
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

    @if ($user->must_change_password)
        <div class="mb-3.5 rounded-wsm border border-[#f1c7c2] bg-[#fff0ee] p-4 text-[#a83d35]">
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
    <div class="card-wsm-white mb-3.5" x-data="{ open: {{ $passwordHasErrors || $user->must_change_password ? 'true' : 'false' }} }" @keydown.escape.window="open = false">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-extrabold">Security</p>
                <p class="mt-0.5 text-xs text-muted">Minimal 8 karakter. Kamu tetap login setelah ganti password.</p>
            </div>
            <button type="button" @click="open = true" class="btn-wsm-black flex-none px-4 py-2.5 text-xs">Ganti
                Password</button>
        </div>

        <div x-show="open" x-cloak
            class="fixed inset-0 z-50 grid place-items-end bg-black/40 p-0 sm:place-items-center sm:p-4"
            x-effect="if (open) $nextTick(() => $refs.current && $refs.current.focus())" role="dialog" aria-modal="true"
            aria-labelledby="password-modal-title">
            <div @click.outside="open = false"
                class="max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-t-4xl bg-cream p-5 sm:rounded-4xl">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-extrabold uppercase text-muted">Security</div>
                        <h3 id="password-modal-title" class="text-lg font-black">Ganti Password</h3>
                        <p class="text-xs text-muted">Minimal 8 karakter dan harus berbeda dari password saat ini.</p>
                    </div>
                    <button type="button" @click="open = false" aria-label="Tutup"
                        class="grid h-9 w-9 flex-none place-items-center rounded-2xl bg-[#ece7dd]"><x-icon name="x"
                            class="h-4 w-4" /></button>
                </div>

                <form method="POST" action="{{ route('employee.profile.password') }}" class="grid gap-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="field-label-wsm">Password Saat Ini</label>
                        <input type="password" name="current_password" x-ref="current" autocomplete="current-password"
                            class="input-wsm mt-1.5" required>
                        @error('current_password')
                            <p class="mt-1 text-[11px] font-extrabold text-[#a83d35]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="field-label-wsm">Password Baru</label>
                        <input type="password" name="password" autocomplete="new-password" class="input-wsm mt-1.5"
                            required minlength="8">
                        @error('password')
                            <p class="mt-1 text-[11px] font-extrabold text-[#a83d35]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="field-label-wsm">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" autocomplete="new-password"
                            class="input-wsm mt-1.5" required minlength="8">
                    </div>

                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                        <button type="button" @click="open = false" class="btn-wsm-white">Batal</button>
                        <button type="submit" class="btn-wsm-black">Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Personal Colors. Teks hex & swatch saling sinkron; halaman ini ikut berubah
        langsung (pratinjau), tapi baru tersimpan setelah "Simpan Warna".
        "Reset" menghapus warna tersimpan dan mengembalikan bawaan WSM. --}}
    <div class="card-wsm-white mt-3.5" x-data="{
        colors: @js($colorsInit),
        vars: { background: '--color-cream', primary: '--color-ink', success: '--color-brand-green', attention: '--color-brand-yellow', danger: '--color-brand-red', leave: '--color-brand-lime' },
        valid(v) { return /^#[0-9a-fA-F]{6}$/.test(v || ''); },
        apply() {
            const b = document.body;
            for (const [key, cssVar] of Object.entries(this.vars)) {
                if (this.valid(this.colors[key])) b.style.setProperty(cssVar, this.colors[key]);
            }
            if (this.valid(this.colors.text)) b.style.color = this.colors.text;
        },
        init() { this.$watch('colors', () => this.apply()); },
    }">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-2xl bg-[#f2f0eb]">
                <x-icon name="palette" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-extrabold">Personal Colors</p>
                <p class="mt-0.5 text-xs text-muted">Ubah tampilan aplikasi khusus untuk kamu.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('employee.profile.theme.update') }}" class="mt-5 grid gap-5">
            @csrf
            @method('PATCH')

            {{-- Pratinjau --}}
            <div class="rounded-2xl border border-line p-3.5"
                :style="`background:${colors.background};color:${colors.text}`">
                <p class="text-[10px] font-extrabold uppercase tracking-widest opacity-60">Pratinjau</p>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[10px] font-black">
                    <span class="rounded-full px-3 py-1.5 text-white" :style="`background:${colors.primary}`">Utama</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]"
                        :style="`background:${colors.success}`">Selesai</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]" :style="`background:${colors.attention}`">Follow
                        Up</span>
                    <span class="rounded-full px-3 py-1.5 text-white"
                        :style="`background:${colors.danger}`">Terlambat</span>
                    <span class="rounded-full px-3 py-1.5 text-[#111]" :style="`background:${colors.leave}`">Cuti</span>
                </div>
            </div>

            @foreach ($themeGroups as $groupLabel => $fields)
                <fieldset class="grid gap-2.5">
                    <legend class="mb-0.5 text-[10px] font-extrabold uppercase tracking-widest text-muted">
                        {{ $groupLabel }}</legend>
                    @foreach ($fields as $key => $label)
                        <div>
                            <div class="flex items-center gap-3 rounded-2xl border border-line bg-white p-2.5">
                                <label
                                    class="relative h-10 w-10 flex-none cursor-pointer overflow-hidden rounded-full border border-black/10 shadow-inner"
                                    :style="`background:${valid(colors.{{ $key }}) ? colors.{{ $key }} : '#ffffff'}`">
                                    <span class="sr-only">Pilih warna {{ $label }}</span>
                                    <input type="color" x-model="colors.{{ $key }}"
                                        class="absolute -inset-2 h-14 w-14 cursor-pointer opacity-0">
                                </label>
                                <span
                                    class="min-w-0 flex-1 truncate text-[13px] font-extrabold">{{ $label }}</span>
                                <input type="text" name="{{ $key }}" x-model="colors.{{ $key }}"
                                    maxlength="7" spellcheck="false" autocomplete="off" required
                                    aria-label="Kode hex {{ $label }}"
                                    class="w-24 flex-none rounded-xl border border-line bg-[#faf8f4] px-2.5 py-2 text-center font-mono text-xs uppercase outline-none focus:border-ink">
                            </div>
                            @error($key)
                                <p class="mt-1 px-1 text-[11px] font-extrabold text-[#a83d35]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </fieldset>
            @endforeach

            <div class="grid grid-cols-[1fr_auto] gap-2">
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
