{{--
    employee/_team-overview.blade.php
    ---------------------------------------------------------------------
    Entry point Team Overview (Absensi Tim & Progress Kerja Tim), khusus
    manajer/owner (gate sama dengan route: role:manajer,owner).
    ---------------------------------------------------------------------
--}}
@if (auth()->user()->isManajer() || auth()->user()->isOwner())
    <div class="{{ $class ?? '' }}">
        <p class="app-label mb-3">Tim Saya</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <a href="{{ route('manajer.team.attendance') }}" class="app-card is-blue block">
                <span class="flex items-center justify-between gap-2"><strong class="text-[15px] font-extrabold">Absensi
                        Tim</strong><span class="app-arrowbtn"><x-icon name="arrow-up-right"
                            class="h-4 w-4" /></span></span>
                <p class="mt-1 text-[12.5px] opacity-75">Siapa yang belum absen, lagi cuti, atau lembur hari ini.</p>
            </a>
            <a href="{{ route('manajer.team.work') }}" class="app-card is-lilac block">
                <span class="flex items-center justify-between gap-2"><strong
                        class="text-[15px] font-extrabold">Progress
                        Kerja Tim</strong><span class="app-arrowbtn"><x-icon name="arrow-up-right"
                            class="h-4 w-4" /></span></span>
                <p class="mt-1 text-[12.5px] opacity-75">Task overdue dan beban kerja tiap anggota tim.</p>
            </a>
        </div>
    </div>
@endif
