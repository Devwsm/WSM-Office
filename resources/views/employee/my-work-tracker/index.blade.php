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
@extends('layouts.employee', ['title' => 'My Work Tracker', 'navActive' => 'home', 'wide' => true])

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

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('employee.home') }}#my-work-tracker"
                class="inline-flex items-center gap-1 text-[12px] font-extrabold text-muted"><x-icon name="arrow-left"
                    class="h-3.5 w-3.5" /> Home</a>
            <h1 class="app-page-title mt-1.5">My Work Tracker</h1>
            <p class="app-page-sub mt-1.5!">
                {{ $openCount }} open · {{ $doneCount }} done
                @if ($overdueCount > 0)
                    · <span class="font-bold text-brand-red">{{ $overdueCount }} lewat deadline</span>
                @endif
            </p>
        </div>
        <a href="{{ route('employee.workTracker.calendar') }}" class="app-btn is-sm flex-none">
            <x-icon name="calendar" class="h-3.5 w-3.5" /> Shared Calendar
        </a>
    </div>

    {{-- Akses kelola: jalan pintas ke Work Control (dashboard), tempat mengelola semua task. --}}
    @if ($canManageWork)
        <a href="{{ route('dashboard.work.tracker.index') }}" class="app-btn is-block justify-between!">
            <span>Kelola semua task di Work Control</span>
            <x-icon name="arrow-up-right" class="h-4 w-4" />
        </a>
    @endif

    {{-- Akses lihat: pilih antara task sendiri atau seluruh task tim (hanya dibaca). --}}
    @if ($canViewAll)
        <div class="app-seg text-[12px] font-extrabold" role="group" aria-label="Cakupan task">
            <a href="{{ $scopeUrl('saya') }}" @if ($scope === 'saya') aria-current="page" @endif
                class="app-seg-item {{ $scope === 'saya' ? 'is-active' : '' }}">Task saya</a>
            <a href="{{ $scopeUrl('semua') }}" @if ($scope === 'semua') aria-current="page" @endif
                class="app-seg-item {{ $scope === 'semua' ? 'is-active' : '' }}">Semua task</a>
        </div>
        @if ($scope === 'semua')
            <p class="text-[12px] text-muted">Seluruh task tim, hanya bisa dilihat. Status dan catatan hanya bisa kamu
                ubah di task yang kamu PIC-nya.</p>
        @endif
    @endif

    {{-- Tab Aktif / Selesai --}}
    <div class="app-seg text-[12px] font-extrabold" role="group" aria-label="Daftar task">
        <a href="{{ $tabUrl('aktif') }}" @if ($tab === 'aktif') aria-current="page" @endif
            class="app-seg-item {{ $tab === 'aktif' ? 'is-active' : '' }}">Aktif
            ({{ $openCount }})</a>
        <a href="{{ $tabUrl('selesai') }}" @if ($tab === 'selesai') aria-current="page" @endif
            class="app-seg-item {{ $tab === 'selesai' ? 'is-active' : '' }}">Selesai
            ({{ $doneCount }})</a>
    </div>

    {{-- Cari + filter status (GET biasa, sama pola filter kalender) --}}
    <form method="GET" action="{{ route('employee.myWork.index') }}"
        class="app-card grid grid-cols-1 gap-3 sm:grid-cols-2">
        @if ($tab === 'selesai')
            <input type="hidden" name="tab" value="selesai">
        @endif
        @if ($scope === 'semua')
            <input type="hidden" name="scope" value="semua">
        @endif
        <div>
            <label for="my-work-search" class="mb-1.5 block text-[12px] font-bold text-muted">Cari</label>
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
            <button type="submit" class="btn-wsm-black py-2! px-5! text-xs!">Cari</button>
            @if ($hasFilter)
                <a href="{{ route('employee.myWork.index', $scopeQuery + ($tab === 'selesai' ? ['tab' => 'selesai'] : [])) }}"
                    class="btn-wsm-white py-2! px-4! text-xs!">Reset</a>
                <span class="text-[12px] text-muted">{{ $items->total() }} task ditemukan</span>
            @endif
        </div>
    </form>

    <div class="grid gap-3 lg:grid-cols-2 min-[1600px]:grid-cols-3">
        @forelse ($items as $item)
            @include('employee._work-item-card', ['item' => $item, 'returnTo' => $returnTo])
        @empty
            <div class="app-card text-center text-[13px] text-muted lg:col-span-full">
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
        <p class="mt-3 text-center text-[11.5px] text-muted">Salah tandai selesai? Ubah statusnya untuk membuka kembali.</p>
    @endif
@endsection
