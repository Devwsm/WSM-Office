{{--
    employee/_paid-leave.blade.php
    ---------------------------------------------------------------------
    Banner "Paid Leave" (padanan paidLeaveBannerV18), App Mode v3: kartu
    mint dengan angka sisa cuti besar, progress terpakai, tanggal reset,
    dan tombol "Ajukan Cuti". Data dari model User langsung (annual_leave_
    entitlement, usedAnnualLeaveDays(), remainingAnnualLeaveDays()).
    Catatan: prorata bulanan di tahun pertama belum ada di modul cuti
    manapun, jadi banner ini sengaja mengikuti jatah flat seperti
    Profile & Request Cuti.
    ---------------------------------------------------------------------
--}}
@php
    $me = auth()->user();
    $entitlement = (int) ($me->annual_leave_entitlement ?? 0);
    $used = $me->usedAnnualLeaveDays();
    $remaining = $me->remainingAnnualLeaveDays();
    $resetInfo = $me->nextWorkAnniversaryOccurrence();
    $usedPct = $entitlement > 0 ? min(100, max(0, round(($remaining / $entitlement) * 100))) : 0;
@endphp

<section class="app-card is-mint app-deco deco-alt app-leave {{ $class ?? '' }}">
    <div class="app-card-head mb-2!">
        <h2 class="app-card-title">Leave &amp; Time Off</h2>
        <x-icon name="sun" class="h-5 w-5 opacity-70" />
    </div>
    <div class="app-leave-body">
        <div class="app-leave-info">
            @if ($me->join_date)
                <p class="text-[13px] font-bold opacity-80">Paid Leave</p>
                <p class="mt-0.5 text-[2.75rem] font-extrabold leading-none tracking-tighter">
                    {{ str_pad((string) $remaining, 2, '0', STR_PAD_LEFT) }}<span
                        class="ml-1.5 text-base font-bold tracking-normal opacity-70">hari</span></p>
                <div class="app-progress mt-3"><i style="width: {{ $usedPct }}%"></i></div>
                <p class="mt-2 text-[12.5px] font-semibold opacity-80">{{ $used }}/{{ $entitlement }} hari
                    terpakai</p>
                <p class="mt-0.5 text-[12.5px] opacity-75">Sisa hangus &amp; reset
                    <strong>{{ $resetInfo ? $resetInfo['date']->translatedFormat('d F Y') : '-' }}</strong>
                </p>
                <a href="{{ route('employee.leave.index') }}" class="app-btn is-lemon is-sm mt-4">
                    Ajukan Cuti <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                </a>
            @else
                <p class="text-[13px] opacity-75">Join date belum diset / leave tidak berlaku.</p>
                <a href="{{ route('employee.leave.index') }}" class="app-btn is-lemon is-sm mt-3">
                    Ajukan Cuti <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                </a>
            @endif

        </div>
        {{-- Kalender mini cuti tim (padanan "Leave Calendar" demo). Tampil walau join date belum diset,
            karena isinya cuti tim, bukan saldo pribadi. --}}
        @include('employee._leave-calendar')
    </div>
</section>
