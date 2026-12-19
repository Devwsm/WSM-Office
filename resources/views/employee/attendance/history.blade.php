{{--
    employee/attendance/history.blade.php
    ---------------------------------------------------------------------
    Riwayat absensi bulanan milik sendiri, navigasi bulan lewat query
    string `bulan` (Y-m). Fase 7: label mode Lapangan/Gigs, nomor sesi,
    penanda "ditutup otomatis", ringkasan potongan kurang jam per blok
    ($shortage). App Mode v3: header dengan panah bulan bulat, ringkasan
    sebagai kartu lemon, daftar baris lembut.
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Riwayat Absensi', 'navActive' => 'riwayat'])
@section('content')
    <div class="flex items-end justify-between gap-3">
        <div>
            <h1 class="app-page-title">Riwayat Absensi</h1>
            <p class="app-page-sub mt-1!">{{ $period->translatedFormat('F Y') }}</p>
        </div>
        <div class="flex gap-1.5">
            <a href="{{ route('employee.attendance.history', ['bulan' => $prevMonth]) }}" class="app-iconbtn"
                aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
            @unless ($isCurrentMonth)
                <a href="{{ route('employee.attendance.history', ['bulan' => $nextMonth]) }}" class="app-iconbtn"
                    aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
            @endunless
        </div>
    </div>

    @if ($shortage['total_shortage_minutes'] > 0)
        <div class="app-card is-lemon app-deco">
            <span class="app-label">Kurang Jam Kerja Bulan Ini</span>
            <strong class="mt-2 block text-[2rem] font-extrabold leading-none tracking-tighter">{{ $shortage['blocks'] }}
                blok</strong>
            <p class="mt-1.5 text-[12.5px] opacity-80">
                ({{ $shortage['total_shortage_minutes'] }} menit, dipotong per blok {{ $blockMinutes }} menit
                @if ($shortage['remainder_minutes'] > 0)
                    — sisa {{ $shortage['remainder_minutes'] }} menit belum genap 1 blok
                @endif
                )
            </p>
        </div>
    @endif

    @if ($rows->isEmpty())
        <div class="app-card text-center">
            <p class="text-[13px] text-muted">Belum ada data absensi di bulan ini.</p>
        </div>
    @else
        <div class="app-card">
            <p class="app-label mb-3">Daftar Presensi</p>
            <div class="list grid gap-2.5 xl:grid-cols-2">
                @foreach ($rows as $row)
                    @include('employee.attendance._history-card', ['row' => $row, 'setting' => $setting])
                @endforeach
            </div>
        </div>
    @endif
@endsection
