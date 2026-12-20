{{--
    employee/_work-tracker.blade.php
    ---------------------------------------------------------------------
    "My Work Tracker" di Home (padanan employeeTasksMarkup), App Mode v3:
    kartu putih dengan 3 tile ringkasan (Open / Completed / Completion),
    daftar 8 task teratas, lalu tombol ke halaman lengkap. Data
    ($openWorkItems, $doneWorkItemsCount, $doneWorkItems, $overdueWork
    ItemsCount) dari HomeController. Section TIDAK disembunyikan walau
    kosong — bagian tetap dari Home.
    ---------------------------------------------------------------------
--}}
@php
    $openCount = $openWorkItems->count();
    $totalCount = $openCount + $doneWorkItemsCount;
    $completionPct = $totalCount > 0 ? (int) round(($doneWorkItemsCount / $totalCount) * 100) : 0;
@endphp
<section id="my-work-tracker" class="app-card scroll-mt-24 {{ $class ?? '' }}">
    <div class="app-card-head items-start!">
        <div class="min-w-0">
            <h2 class="app-card-title">My Work Tracker</h2>
            <p class="mt-0.5 text-[12.5px] text-muted">Let's make things happen.</p>
            <p class="mt-1 text-[12px] font-bold text-muted">{{ $openCount }} open · {{ $doneWorkItemsCount }} done
            </p>
        </div>
        <a href="{{ route('employee.workTracker.calendar') }}" class="app-btn is-sm flex-none">
            <x-icon name="calendar" class="h-3.5 w-3.5" /> Shared Calendar
        </a>
    </div>

    <div class="grid grid-cols-2 gap-2.5 md:grid-cols-3">
        <div class="app-tile is-lemon">
            <p class="text-[12px] font-semibold opacity-75">Open Tasks</p>
            <p class="mt-1 text-[1.9rem] font-extrabold leading-none tracking-tighter">{{ $openCount }}</p>
        </div>
        <div class="app-tile is-mint">
            <p class="text-[12px] font-semibold opacity-75">Completed</p>
            <p class="mt-1 text-[1.9rem] font-extrabold leading-none tracking-tighter">{{ $doneWorkItemsCount }}</p>
        </div>
        <div class="app-tile is-lilac col-span-2 md:col-span-1">
            <div class="flex items-center justify-between text-[12px] font-semibold">
                <span class="opacity-75">Completion</span><strong>{{ $completionPct }}%</strong>
            </div>
            <div class="app-progress mt-2"><i style="width: {{ $completionPct }}%"></i></div>
        </div>
    </div>

    <div class="mt-4 grid gap-3 md:grid-cols-2 min-[1600px]:grid-cols-3">
        @forelse ($openWorkItems->take(8) as $item)
            @include('employee._work-item-card', ['item' => $item])
        @empty
            <div class="app-tile text-center text-[13px] text-muted md:col-span-full">Tidak ada item aktif.</div>
        @endforelse
    </div>

    {{-- Home hanya memuat 8 task teratas; semuanya (aktif + selesai, cari, filter status)
        ada di halaman My Work Tracker. Tombolnya selalu ada selama ada task. --}}
    @if ($openWorkItems->isNotEmpty() || $doneWorkItemsCount > 0)
        <a href="{{ route('employee.myWork.index') }}" class="app-btn is-block mt-4 justify-between!">
            <span class="text-left">
                @if ($openWorkItems->count() > 8)
                    Lihat semua task ({{ $openWorkItems->count() - 8 }} lagi belum tampil)
                @else
                    Buka halaman My Work Tracker
                @endif
                @if (($overdueWorkItemsCount ?? 0) > 0)
                    <span class="ml-1 font-semibold text-muted">· {{ $overdueWorkItemsCount }} lewat deadline</span>
                @endif
            </span>
            <x-icon name="arrow-up-right" class="h-4 w-4" />
        </a>
    @endif

    {{-- Riwayat task selesai. Ubah statusnya untuk membuka kembali task yang tidak sengaja ditandai Done. --}}
    @if (($doneWorkItems ?? collect())->isNotEmpty())
        <details class="mt-3 rounded-[18px] bg-(--app-soft) p-3.5">
            <summary class="cursor-pointer text-[12px] font-extrabold text-muted">
                Lihat item selesai ({{ $doneWorkItems->count() }} terbaru dari {{ $doneWorkItemsCount }})
            </summary>
            <p class="mb-2 mt-2 text-[11.5px] text-muted">Salah tandai selesai? Ubah statusnya untuk membuka kembali.
            </p>
            <div class="grid gap-3 md:grid-cols-2 min-[1600px]:grid-cols-3">
                @foreach ($doneWorkItems as $item)
                    @include('employee._work-item-card', ['item' => $item])
                @endforeach
            </div>
        </details>
    @endif
</section>
