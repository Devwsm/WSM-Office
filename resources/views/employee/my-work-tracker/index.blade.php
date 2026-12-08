{{--
    employee/my-work-tracker/index.blade.php
    ---------------------------------------------------------------------
    2026-12-08 — Halaman lengkap "My Work Tracker". Home hanya memuat 8 task
    teratas supaya ringkas; di sini semua task milik sendiri (PIC utama atau
    PIC tambahan) tampil: tab Aktif / Selesai, kolom cari, dan filter status
    (tickbox). Ubah status & catatan memakai kartu yang sama dengan Home
    (_work-item-card) dan kembali ke halaman ini lengkap dengan filternya.

    Data dari Employee\MyWorkItemController::index(). Isi menurut akses Work:
    - tanpa akses: hanya task yang berhubungan dengannya;
    - akses "lihat": task miliknya + pilihan "Semua task" (seluruh task tim,
      hanya dibaca kecuali task miliknya);
    - akses "kelola": task miliknya + tombol ke Work Control (dashboard).
    Ubah status & catatan selalu hanya untuk task yang dia PIC-nya.
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'My Work Tracker', 'navActive' => 'home'])

@section('content')
    @php
        $scopeQuery = $scope === 'semua' ? ['scope' => 'semua'] : [];
        $baseQuery = array_filter(['q' => $search !== '' ? $search : null]) + $scopeQuery;
        $tabUrl = fn(string $t) => route(
            'employee.myWork.index',
            $baseQuery + ($t === 'selesai' ? ['tab' => 'selesai'] : []),
        );
        $scopeUrl = fn(string $s) => route(
            'employee.myWork.index',
            ($s === 'semua' ? ['scope' => 'semua'] : []) + ($tab === 'selesai' ? ['tab' => 'selesai'] : []),
        );
        $clearStatusUrl = route('employee.myWork.index', $baseQuery + ($tab === 'selesai' ? ['tab' => 'selesai'] : []));
        $hasFilter = $search !== '' || $statuses !== [];
    @endphp

    <div class="mb-4 flex items-start justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('employee.home') }}#my-work-tracker" class="text-[11px] font-extrabold text-muted">← Home</a>
            <h1 class="mt-1 text-[30px] font-black leading-none tracking-tight">My Work Tracker</h1>
            <p class="mt-1.5 text-xs text-muted">
                {{ $openCount }} open · {{ $doneCount }} done
                @if ($overdueCount > 0)
                    · <span class="font-bold text-[#9b392f]">{{ $overdueCount }} lewat deadline</span>
                @endif
            </p>
        </div>
        <a href="{{ route('employee.workTracker.calendar') }}"
            class="flex-none rounded-full border border-line bg-white px-3.5 py-2.5 text-[11px] font-extrabold text-ink shadow-[0_8px_18px_-14px_rgba(16,16,16,0.4)] transition hover:bg-cream">
            <x-icon name="calendar" class="mr-1 inline-block h-3.5 w-3.5 align-[-2px]" /> Shared Calendar
        </a>
    </div>

    {{-- Akses kelola: jalan pintas ke Work Control (dashboard), tempat mengelola semua task. --}}
    @if ($canManageWork)
        <a href="{{ route('dashboard.work.tracker.index') }}"
            class="mb-3.5 flex items-center justify-between gap-3 rounded-3xl border border-line bg-white px-4 py-3 text-[12px] font-extrabold text-ink transition hover:bg-cream">
            <span>Kelola semua task di Work Control</span>
            <span aria-hidden="true">→</span>
        </a>
    @endif

    {{-- Akses lihat: pilih antara task sendiri atau seluruh task tim (hanya dibaca). --}}
    @if ($canViewAll)
        <div class="mb-3 inline-flex rounded-2xl border border-line bg-white p-0.5 text-[11px] font-extrabold"
            role="group" aria-label="Cakupan task">
            <a href="{{ $scopeUrl('saya') }}" @if ($scope === 'saya') aria-current="page" @endif
                class="rounded-[14px] px-4 py-2 {{ $scope === 'saya' ? 'bg-ink text-white' : 'text-ink' }}">Task saya</a>
            <a href="{{ $scopeUrl('semua') }}" @if ($scope === 'semua') aria-current="page" @endif
                class="rounded-[14px] px-4 py-2 {{ $scope === 'semua' ? 'bg-ink text-white' : 'text-ink' }}">Semua task</a>
        </div>
        @if ($scope === 'semua')
            <p class="mb-3 text-[11px] text-muted">Seluruh task tim, hanya bisa dilihat. Status dan catatan hanya bisa kamu
                ubah di task yang kamu PIC-nya.</p>
        @endif
    @endif

    {{-- Tab Aktif / Selesai --}}
    <div class="mb-3.5 inline-flex rounded-2xl border border-line bg-white p-0.5 text-[11px] font-extrabold" role="group"
        aria-label="Daftar task">
        <a href="{{ $tabUrl('aktif') }}" @if ($tab === 'aktif') aria-current="page" @endif
            class="rounded-[14px] px-4 py-2 {{ $tab === 'aktif' ? 'bg-ink text-white' : 'text-ink' }}">Aktif
            ({{ $openCount }})</a>
        <a href="{{ $tabUrl('selesai') }}" @if ($tab === 'selesai') aria-current="page" @endif
            class="rounded-[14px] px-4 py-2 {{ $tab === 'selesai' ? 'bg-ink text-white' : 'text-ink' }}">Selesai
            ({{ $doneCount }})</a>
    </div>

    {{-- Cari + filter status (GET biasa, sama pola filter kalender) --}}
    <form method="GET" action="{{ route('employee.myWork.index') }}"
        class="mb-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
        @if ($tab === 'selesai')
            <input type="hidden" name="tab" value="selesai">
        @endif
        @if ($scope === 'semua')
            <input type="hidden" name="scope" value="semua">
        @endif
        <div>
            <label for="my-work-search" class="mb-1 block text-[10px] font-extrabold uppercase text-muted">Cari</label>
            <input id="my-work-search" type="search" name="q" value="{{ $search }}" maxlength="100"
                placeholder="Judul, catatan, project, atau section…" class="input-wsm">
        </div>
        @if ($tab === 'aktif')
            @include('partials.status-filter', [
                'statuses' => $statuses,
                'statusOptions' => $statusOptions,
                'clearUrl' => $clearStatusUrl,
            ])
        @endif
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="btn-wsm-black py-2! px-4! text-xs!">Cari</button>
            @if ($hasFilter)
                <a href="{{ route('employee.myWork.index', $scopeQuery + ($tab === 'selesai' ? ['tab' => 'selesai'] : [])) }}"
                    class="btn-wsm-white py-2! px-4! text-xs!">Reset</a>
                <span class="text-[11px] text-muted">{{ $items->total() }} task ditemukan</span>
            @endif
        </div>
    </form>

    <div class="grid gap-3">
        @forelse ($items as $item)
            @include('employee._work-item-card', ['item' => $item, 'returnTo' => $returnTo])
        @empty
            <div class="app-card text-center text-xs text-muted">
                @if ($hasFilter)
                    Tidak ada task yang cocok dengan pencarian atau filter ini.
                @elseif ($tab === 'selesai')
                    Belum ada task yang selesai.
                @else
                    Tidak ada task aktif. 🎉
                @endif
            </div>
        @endforelse
    </div>

    @if ($items->hasPages())
        <div class="mt-4">{{ $items->links() }}</div>
    @endif

    @if ($tab === 'selesai' && $items->isNotEmpty())
        <p class="mt-3 text-center text-[10px] text-muted">Salah tandai selesai? Ubah statusnya untuk membuka kembali.</p>
    @endif
@endsection
