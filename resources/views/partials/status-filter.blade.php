{{--
    partials/status-filter.blade.php
    ---------------------------------------------------------------------
    2026-12-08 — Filter status task dengan tickbox (boleh pilih lebih dari satu):
    Pending, On Development, Follow Up, Confirmed, Done, Postpone. Dipakai di
    halaman My Work Tracker, Kalender Bersama karyawan, dan Timeline Calendar
    dashboard. HARUS berada di dalam <form method="GET">; filter baru dikirim
    saat tombol "Terapkan" ditekan (bukan tiap centang, supaya pilihan ganda
    tidak terus menutup).

    Parameter:
    - $statuses      daftar status terpilih (array string)
    - $statusOptions daftar pilihan status (array string)
    - $clearUrl      alamat untuk menghapus filter status (halaman yang sama tanpa status)
    - $label         (opsional) judul kolom, default "Status"
    ---------------------------------------------------------------------
--}}
@php
    $selectedStatuses = $statuses ?? [];
    $selectedCount = count($selectedStatuses);
@endphp
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <label
        class="app-filter-label mb-1 block text-[10px] font-extrabold uppercase text-muted">{{ $label ?? 'Status' }}</label>
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true"
        class="input-wsm flex w-full items-center justify-between gap-2 text-left">
        <span class="truncate">
            @if ($selectedCount === 0)
                Semua Status
            @elseif ($selectedCount <= 2)
                {{ implode(', ', $selectedStatuses) }}
            @else
                {{ $selectedCount }} status dipilih
            @endif
        </span>
        <span aria-hidden="true" class="flex-none text-muted">▾</span>
    </button>
    <div x-show="open" x-cloak
        class="absolute left-0 z-30 mt-1 w-full min-w-52 rounded-2xl border border-line bg-paper p-2 shadow-[0_18px_40px_-20px_rgba(16,16,16,0.45)]">
        @foreach ($statusOptions as $option)
            <label
                class="flex cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-[12px] font-bold hover:bg-cream">
                <input type="checkbox" name="status[]" value="{{ $option }}" @checked(in_array($option, $selectedStatuses, true))
                    class="h-4 w-4 flex-none accent-black">
                {{ $option }}
            </label>
        @endforeach
        <div class="mt-1.5 flex items-center justify-between gap-2 border-t border-line px-1 pt-2">
            @if ($selectedCount > 0)
                <a href="{{ $clearUrl }}" class="text-[11px] font-extrabold text-muted underline">Hapus filter</a>
            @else
                <span></span>
            @endif
            <button type="submit" class="btn-wsm-black py-2! px-4! text-xs!">Terapkan</button>
        </div>
    </div>
</div>
