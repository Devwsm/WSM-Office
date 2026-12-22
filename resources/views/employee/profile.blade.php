{{--
    employee/profile.blade.php
    Kiri: identitas (foto, sisa cuti, anniversary, data kerja). Kanan: tab Akun, Maskot, Warna.
    Di HP semuanya menumpuk satu kolom.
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
        $serviceLabel = $user->serviceDurationLabel();
        $anniversary = $user->nextWorkAnniversaryOccurrence();
        $yearPct = $anniversary ? max(0, min(100, (int) round(((365 - $anniversary['days']) / 365) * 100))) : 0;
        $leaveUsed = max(0, (int) $user->annual_leave_entitlement - $user->remainingAnnualLeaveDays());
        $passwordHasErrors = $errors->has('current_password') || $errors->has('password');
    @endphp

    @php
        $defaultTab = 'akun';
        if (collect(array_keys($themeDefaults))->contains(fn($k) => $errors->has($k))) {
            $defaultTab = 'tampilan';
        }
        foreach (array_keys(\App\Models\User::MASCOT_MOODS) as $mood) {
            if ($errors->getBag('mascot_' . $mood)->any()) {
                $defaultTab = 'maskot';
            }
        }
        $forceTab = $errors->any() || $defaultTab !== 'akun' || $user->must_change_password;
        $facts = array_filter([
            'Divisi' => $user->division,
            'Atasan' => $user->manager?->name,
            'Tim kerja' => $user->workTeam() !== 'other' ? $user->workTeamLabel() : null,
            'Ulang tahun' => $user->birth_date?->translatedFormat('d F'),
            'Tanggal masuk' => $user->join_date?->translatedFormat('d M Y'),
            'Lama bekerja' => $serviceLabel,
        ]);
    @endphp

    <h1 class="app-page-title">Profile</h1>

    @if ($user->must_change_password)
        <div class="app-card app-alert">
            <p class="text-sm font-extrabold">Ganti password dulu</p>
            <p class="mt-1 text-xs">
                Password kamu masih sementara (hasil reset atau password awal akun). Isi "Password Saat Ini" dengan
                password sementara itu, lalu buat password baru. Halaman lain baru bisa dibuka setelah ini selesai.
            </p>
        </div>
    @endif

    <div class="grid min-w-0 gap-4 lg:grid-cols-3 lg:items-start">
        {{-- Identitas: access card dua sisi + ringkasan kerja --}}
        <section class="mx-auto grid w-full min-w-0 max-w-sm gap-4" aria-label="Kartu member {{ $user->name }}"
            x-data="{ tooBig: false, flipped: false }">
            <div class="perspective-distant">
                <div class="grid transform-3d transition-transform duration-700 motion-reduce:transition-none"
                    :class="flipped && 'rotate-y-180'">

                    {{-- Depan: artist pass, senada dengan seni di sisi belakang --}}
                    <div class="relative col-start-1 row-start-1 flex min-w-0 flex-col overflow-hidden rounded-3xl border border-ink bg-paper text-ink shadow-xl backface-hidden"
                        :inert="flipped">
                        <div class="relative h-36 flex-none overflow-hidden bg-ink">
                            <svg class="absolute inset-0 h-full w-full" viewBox="0 0 320 144"
                                preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                                <circle cx="286" cy="26" r="92" class="fill-brand-yellow" />
                                <g class="stroke-ink" stroke-width="1.5" opacity=".35">
                                    <circle cx="286" cy="26" r="74" />
                                    <circle cx="286" cy="26" r="58" />
                                    <circle cx="286" cy="26" r="42" />
                                </g>
                                <circle cx="286" cy="26" r="24" class="fill-brand-red" />
                                <path d="M0 62a82 82 0 0 1 82 82H0z" class="fill-brand-green" />
                                <path d="M82 144a38 38 0 0 1 76 0z" class="fill-brand-lime" />
                                <path d="M-10 108C30 70 62 132 104 100s70-40 108-4 74 26 120-20" class="stroke-paper"
                                    stroke-width="2" stroke-linecap="round" />
                            </svg>
                            <span class="absolute left-1/2 top-3 h-2 w-16 -translate-x-1/2 rounded-full bg-paper"
                                aria-hidden="true"></span>
                            <p class="absolute left-4 top-8 text-3xl font-black leading-none tracking-tighter"
                                style="color: var(--color-on-ink, var(--color-paper))">WSM</p>
                        </div>

                        <div class="relative -mt-14 flex justify-center">
                            <div class="relative">
                                <span class="absolute -inset-2 -rotate-6 rounded-3xl bg-brand-lime"
                                    aria-hidden="true"></span>
                                <span class="absolute -inset-2 rotate-3 rounded-3xl border-2 border-ink"
                                    aria-hidden="true"></span>
                                <div class="relative flex-none">
                                    <x-avatar :user="$user"
                                        class="h-28 w-28 rounded-3xl bg-brand-yellow! text-2xl text-ink!" />
                                    <form method="POST" action="{{ route('employee.profile.avatar.update') }}"
                                        enctype="multipart/form-data">
                                        @csrf
                                        <label
                                            class="absolute -bottom-1.5 -right-1.5 grid h-8 w-8 cursor-pointer place-items-center rounded-full border-2 border-paper bg-brand-yellow text-ink shadow transition hover:scale-110"
                                            title="{{ $user->hasAvatar() ? 'Ganti foto' : 'Tambah foto' }}">
                                            <x-icon name="camera" class="h-4 w-4" />
                                            <span
                                                class="sr-only">{{ $user->hasAvatar() ? 'Ganti Foto' : 'Tambah Foto' }}</span>
                                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                                                class="hidden"
                                                @change="
                                    tooBig = $el.files[0] && $el.files[0].size > 2097152;
                                    if ($el.files[0] && !tooBig) { $el.form.submit(); }
                                ">
                                        </label>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 pt-5 text-center">
                            <h2 class="text-3xl font-black uppercase leading-none tracking-tighter wrap-anywhere">
                                {{ $user->name }}</h2>
                            <p
                                class="mt-2 inline-block -rotate-2 rounded-lg bg-brand-yellow px-3 py-1 text-xs font-black uppercase tracking-widest text-ink">
                                {{ $user->job_title ?: $user->roleLabel() }}</p>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 px-5">
                            @foreach (array_filter(['Divisi' => $user->division, 'Atasan' => $user->manager?->name]) as $label => $value)
                                <div class="min-w-0">
                                    <dt class="text-xs font-bold uppercase tracking-widest text-muted">{{ $label }}
                                    </dt>
                                    <dd class="text-sm font-black wrap-anywhere">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        {{-- Sobekan tiket --}}
                        <div class="relative mt-auto pt-4" aria-hidden="true">
                            <div class="border-t-2 border-dashed border-ink/20"></div>
                            <span
                                class="absolute -left-3 bottom-0 h-6 w-6 translate-y-3 rounded-full border border-ink bg-cream"></span>
                            <span
                                class="absolute -right-3 bottom-0 h-6 w-6 translate-y-3 rounded-full border border-ink bg-cream"></span>
                        </div>

                        <div class="flex items-end justify-between gap-3 px-5 pb-4 pt-4">
                            <div class="min-w-0">
                                <p class="text-lg font-black leading-tight">{{ $memberId }}</p>
                                @if ($user->join_date)
                                    <p class="text-xs font-bold text-muted">
                                        {{ 'Bergabung ' . $user->join_date->translatedFormat('M Y') }}</p>
                                @endif
                                <p class="text-xs font-bold text-muted">{{ $user->roleLabel() . ' · Access Card' }}</p>
                            </div>
                            <div class="flex h-10 flex-none items-end gap-1" aria-hidden="true">
                                @foreach (['h-4 bg-brand-green', 'h-7 bg-ink', 'h-10 bg-brand-red', 'h-6 bg-ink', 'h-9 bg-brand-yellow', 'h-5 bg-ink', 'h-8 bg-brand-green'] as $bar)
                                    <span class="w-1.5 rounded-full {{ $bar }}"></span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Belakang: identitas WSM, sama untuk semua karyawan --}}
                    <div class="relative col-start-1 row-start-1 min-w-0 rotate-y-180 overflow-hidden rounded-3xl bg-ink shadow-xl backface-hidden"
                        style="color: var(--color-on-ink, var(--color-paper))" :inert="!flipped">
                        {{-- Komposisi abstrak: piringan hitam, matahari, dan gelombang suara --}}
                        <svg class="absolute inset-0 h-full w-full" viewBox="0 0 320 460"
                            preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                            <circle cx="250" cy="120" r="150" class="fill-brand-yellow" />
                            <g class="stroke-ink" stroke-width="1.5" opacity=".35">
                                @foreach ([132, 114, 96, 78, 60] as $r)
                                    <circle cx="250" cy="120" r="{{ $r }}" />
                                @endforeach
                            </g>
                            <circle cx="250" cy="120" r="38" class="fill-brand-red" />
                            <circle cx="250" cy="120" r="8" class="fill-paper" />
                            <path d="M0 150a105 105 0 0 1 105 105H0z" class="fill-brand-green" />
                            <path d="M105 255a70 70 0 0 0 140 0z" class="fill-brand-lime" />
                            <g class="stroke-paper" stroke-width="2" stroke-linecap="round">
                                <path d="M-10 318C40 270 70 360 120 318s80-48 120 0 60 20 90-14" />
                                <path d="M-10 332C40 290 75 372 125 332s75-40 115 0 60 24 90-6" opacity=".5" />
                                <path d="M-10 346C40 312 80 384 130 346s70-30 110 0 60 28 90 2" opacity=".25" />
                            </g>
                            <path d="M38 44v28M24 58h28M28 48l20 20M48 48 28 68" class="stroke-brand-lime"
                                stroke-width="4" stroke-linecap="round" />
                        </svg>
                        <div class="relative flex h-full flex-col justify-end p-6">
                            <p class="text-7xl font-black leading-none tracking-tighter">WSM</p>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="h-1 w-10 flex-none rounded-full bg-brand-yellow"></span>
                                <p class="text-xs font-black uppercase tracking-widest">Whisnu Santika Musik</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" class="app-btn is-block" @click="flipped = !flipped" :aria-pressed="flipped">Balik
                kartu</button>
            @if ($user->hasAvatar())
                <button type="submit" form="avatar-remove-form" class="mt-3 text-xs font-bold text-brand-red">Hapus
                    Foto</button>
            @endif
            <p x-show="tooBig" x-cloak class="mt-1 px-1 text-[12px] font-extrabold text-brand-red">Ukuran foto maksimal
                2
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


            <div class="app-card">
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-2xl bg-brand-lime/30 p-3">
                        <p class="text-2xl font-black">{{ $user->remainingAnnualLeaveDays() }} <span
                                class="text-xs">hari</span></p>
                        <p class="text-xs text-muted">Sisa Cuti Tahunan</p>
                    </div>
                    <div class="rounded-2xl bg-brand-yellow/30 p-3">
                        <p class="text-2xl font-black">{{ $anniversary ? $anniversary['days'] : '-' }} <span
                                class="text-xs">hari</span></p>
                        <p class="text-xs text-muted">
                            {{ $anniversary ? 'Menuju tahun ke-' . $anniversary['years'] : 'Anniversary' }}</p>
                    </div>
                </div>
                @if ($anniversary)
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-ink/10" role="progressbar"
                        aria-label="Menuju anniversary" aria-valuenow="{{ $yearPct }}" aria-valuemin="0"
                        aria-valuemax="100">
                        <div class="h-full rounded-full bg-brand-green" style="width: {{ $yearPct }}%"></div>
                    </div>
                @endif

                <dl class="mt-3 divide-y divide-ink/10 text-sm">
                    @foreach (array_diff_key($facts, ['Divisi' => 1, 'Atasan' => 1]) as $label => $value)
                        <div class="flex justify-between gap-3 py-2">
                            <dt class="flex-none text-muted">{{ $label }}</dt>
                            <dd class="min-w-0 text-right font-bold wrap-anywhere">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- Pengaturan: dipisah per tab, tab terakhir diingat --}}
        <div class="grid min-w-0 content-start gap-4 lg:col-span-2" x-data="{ tab: '{{ $defaultTab }}' }" x-init="@unless ($forceTab) try { tab = sessionStorage.getItem('profileTab') || tab } catch (e) {} @endunless
        $watch('tab', v => { try { sessionStorage.setItem('profileTab', v) } catch (e) {} })">
            <div class="grid grid-cols-3 gap-2" role="tablist">
                @foreach (['akun' => 'Akun', 'maskot' => 'Maskot', 'tampilan' => 'Warna'] as $key => $label)
                    <button type="button" role="tab" class="app-btn is-block" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' && 'is-primary'"
                        :aria-selected="tab === '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>

            <div x-show="tab === 'akun'" @if ($defaultTab !== 'akun') x-cloak @endif>
                <div class="app-card" x-data="{ open: {{ $passwordHasErrors || $user->must_change_password ? 'true' : 'false' }} }">
                    <p class="app-card-title text-base!">Keamanan akun</p>
                    <dl class="mt-3 divide-y divide-ink/10 text-sm">
                        @foreach (['Email login' => $user->email, 'Login terakhir' => $user->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum tercatat', 'Level akun' => $user->roleLabel()] as $label => $value)
                            <div class="flex flex-wrap justify-between gap-x-3 py-3">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="min-w-0 font-bold wrap-anywhere">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <button type="button" @click="open = true" class="app-btn is-primary mt-3 w-full sm:w-auto">
                        <x-icon name="lock" class="h-4 w-4" /> Ganti Password
                    </button>
                    <x-sheet show="open" sheet-id="password-modal-title" eyebrow="Security" title="Ganti Password"
                        sub="Minimal 8 karakter dan harus berbeda dari password saat ini." size="sm">
                        <form method="POST" action="{{ route('employee.profile.password') }}" class="grid gap-3.5"
                            x-effect="if (open) $nextTick(() => $refs.current && $refs.current.focus())">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="field-label-wsm mb-1.5">Password Saat Ini</label>
                                <input type="password" name="current_password" x-ref="current"
                                    autocomplete="current-password" class="input-wsm" required>
                                @error('current_password')
                                    <p class="mt-1 text-[12px] font-extrabold text-brand-red">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="field-label-wsm mb-1.5">Password Baru</label>
                                <input type="password" name="password" autocomplete="new-password" class="input-wsm"
                                    required minlength="8">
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
            </div>

            <div x-show="tab === 'maskot'" @if ($defaultTab !== 'maskot') x-cloak @endif>
                @include('employee._mascot-settings', ['user' => $user])
            </div>

            <div x-show="tab === 'tampilan'" @if ($defaultTab !== 'tampilan') x-cloak @endif>
                {{-- Personal Colors. Teks hex & swatch saling sinkron; halaman ini ikut berubah
        langsung (pratinjau), tapi baru tersimpan setelah "Simpan Warna".
        "Reset" menghapus pilihan tersimpan dan kembali ke template Klasik WSM. --}}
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

                    <form method="POST" action="{{ route('employee.profile.theme.update') }}" class="mt-5 grid gap-5"
                        data-confirm="Warna tampilan baru ini akan disimpan dan dipakai di akun kamu."
                        data-confirm-title="Simpan warna?" data-confirm-button="Ya, simpan">
                        @csrf
                        @method('PATCH')

                        {{-- Template tampilan: Candy Bento (Office Manager) atau Klasik WSM (lama) --}}
                        <input type="hidden" name="template" :value="template">
                        <fieldset class="grid gap-2.5">
                            <legend class="mb-0.5 text-[11px] font-extrabold uppercase tracking-widest text-muted">Template
                            </legend>
                            <div class="grid gap-2.5 sm:grid-cols-2">
                                @foreach (\App\Models\User::TEMPLATES as $tplKey => $tpl)
                                    <button type="button" @click="pick('{{ $tplKey }}')" class="app-tpl"
                                        :class="template === '{{ $tplKey }}' ? 'is-on' : ''"
                                        :aria-pressed="template === '{{ $tplKey }}' ? 'true' : 'false'">
                                        <span class="app-tpl-swatches" aria-hidden="true">
                                            @foreach (['background', 'primary', 'success', 'attention', 'danger'] as $swatch)
                                                <i
                                                    style="background: {{ \App\Models\User::THEME_PRESETS[$tplKey][$swatch] }}"></i>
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
                                <span class="rounded-full px-3 py-1.5 text-[#111]"
                                    :style="`background:${colors.attention}`">Follow
                                    Up</span>
                                <span class="rounded-full px-3 py-1.5 text-white"
                                    :style="`background:${colors.danger}`">Terlambat</span>
                                <span class="rounded-full px-3 py-1.5 text-[#111]"
                                    :style="`background:${colors.leave}`">Cuti</span>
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
                                                    x-model="colors.{{ $key }}" maxlength="7"
                                                    spellcheck="false" autocomplete="off" required
                                                    aria-label="Kode hex {{ $label }}" class="app-hex">
                                            </div>
                                            @error($key)
                                                <p class="mt-1 px-1 text-[12px] font-extrabold text-brand-red">
                                                    {{ $message }}</p>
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
                    <form id="theme-reset-form" method="POST" action="{{ route('employee.profile.theme.reset') }}"
                        class="hidden" data-confirm="Tampilan kamu dikembalikan ke template Klasik WSM."
                        data-confirm-title="Reset warna?" data-confirm-button="Ya, reset">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
