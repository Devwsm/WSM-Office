{{--
    employee/_team-overview.blade.php
    ---------------------------------------------------------------------
    README #40 — entry point ke Team Overview (Absensi Tim & Progress
    Kerja Tim), khusus role manajer/owner (sama gate dengan route-nya:
    role:manajer,owner). Ditaruh di Home App Mode, bukan header
    (employee-header-actions cuma muat 2 tombol dengan nyaman di layar
    kecil, dan ini punya 2 tujuan link, bukan 1) dan bukan bottom-nav
    (5 slot yang ada sudah tetap, lihat layouts/employee.blade.php).
    ---------------------------------------------------------------------
--}}
@if (auth()->user()->isManajer() || auth()->user()->isOwner())
    <div class="employee-section">
        <p class="app-label mb-3" style="--dot:var(--color-ink)">Tim Saya</p>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <a href="{{ route('manajer.team.attendance') }}" class="app-card block transition hover:-translate-y-0.5">
                <span class="flex items-center justify-between gap-2"><strong class="text-sm">Absensi Tim</strong><x-icon
                        name="arrow-up-right" class="h-4 w-4 text-muted" /></span>
                <p class="mt-1 text-[11px] text-muted">Siapa yang belum absen, lagi cuti, atau lembur hari ini.</p>
            </a>
            <a href="{{ route('manajer.team.work') }}" class="app-card block transition hover:-translate-y-0.5">
                <span class="flex items-center justify-between gap-2"><strong class="text-sm">Progress Kerja
                        Tim</strong><x-icon name="arrow-up-right" class="h-4 w-4 text-muted" /></span>
                <p class="mt-1 text-[11px] text-muted">Task overdue dan beban kerja tiap anggota tim.</p>
            </a>
        </div>
    </div>
@endif
