{{--
    employee/_team-moments.blade.php
    ---------------------------------------------------------------------
    App Mode quick win (2026-09-09, ronde 5 dari audit README) —
    padanan `teamCelebrationMarkup()` / `celebrationRows(45)` di
    prototype: daftar ulang tahun & work anniversary SEMUA karyawan
    (bukan cuma diri sendiri, beda dari `_milestones.blade.php`) yang
    jatuh dalam 45 hari ke depan, maksimal 6 baris, diurut dari yang
    paling dekat.

    `$teamMoments` dioper dari HomeController (butuh query lintas-user,
    beda dari Milestones pribadi yang manggil `auth()->user()`
    langsung). Section ini disembunyikan total kalau kosong — sama
    seperti prototype (`if(!rows.length)return''`).

    Posisi: PERSIS urutan prototype sejak Fase 9 (2026-09-09) — setelah
    "My Work Tracker", sebelum "Role Dashboard" entry point (tombol
    "Dashboard" di header, lihat layouts/employee.blade.php). Sebelum
    Fase 9 ada, section ini sempat ditaruh sementara sebelum "Latest
    Attendance" (ronde 5) karena My Work Tracker belum dibangun —
    sekarang sudah di posisi final.
    ---------------------------------------------------------------------
--}}
@if ($teamMoments->isNotEmpty())
    <div class="app-card">
        <p class="app-label mb-4" style="--dot:var(--color-brand-red)">Team Moments</p>
        <div class="grid gap-2.5">
            @foreach ($teamMoments as $row)
                <div class="app-tile flex items-center justify-between gap-3 py-3!">
                    <div class="min-w-0">
                        <strong class="block truncate text-xs font-black">
                            {{ $row['type'] === 'birthday' ? '🎂' : '🎉' }} {{ $row['user']->name }}
                        </strong>
                        <span class="text-[10px] text-muted">
                            {{ $row['type'] === 'birthday' ? 'Birthday' : 'Work Anniversary' }}
                            @if ($row['years'])
                                · {{ $row['years'] }} tahun
                            @endif
                        </span>
                    </div>
                    <strong
                        class="flex-none rounded-full bg-white px-2.5 py-1 text-[11px]">{{ $row['date']->translatedFormat('d M') }}</strong>
                </div>
            @endforeach
        </div>
    </div>
@endif
