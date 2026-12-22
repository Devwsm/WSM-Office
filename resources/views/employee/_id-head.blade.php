{{--
    Kepala kartu bergaya kartu member (Profile): label perusahaan, judul, dan detail.
    Props: $title, $sub, $tag, $code, $tiles (label => isi).
--}}
<div class="app-member p-4!">
    <span class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-white/10"></span>
    <div class="relative flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2.5">
            <span
                class="grid h-8 w-8 flex-none place-items-center rounded-xl bg-brand-yellow text-[8px] font-black text-ink">WSM</span>
            <span
                class="truncate text-[10px] font-extrabold uppercase tracking-[0.18em] opacity-70">{{ $code }}</span>
        </div>
        <span
            class="flex-none rounded-full border border-current px-2.5 py-1 text-[9px] font-black uppercase tracking-widest opacity-80">{{ $tag }}</span>
    </div>
    <p class="relative mt-3 text-lg font-black leading-tight">{{ $title }}</p>
    <p class="relative mt-0.5 text-xs leading-relaxed opacity-70">{{ $sub }}</p>
    <dl class="relative mt-3 grid grid-cols-2 gap-x-4 gap-y-3 rounded-2xl bg-white/10 p-3.5">
        @foreach ($tiles as $label => $value)
            <div class="min-w-0">
                <dt class="text-[9px] font-extrabold uppercase tracking-widest opacity-50">{{ $label }}</dt>
                <dd class="mt-0.5 text-[13px] font-bold wrap-anywhere">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</div>
