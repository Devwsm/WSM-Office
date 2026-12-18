{{--
    employee/_request-tabs.blade.php
    ---------------------------------------------------------------------
    Tab pill halaman Request (padanan demo: Izin/Cuti | Lembur | Koreksi
    Presensi). Tiga halaman tetap punya route sendiri; tab ini hanya
    pindah di antaranya. Wajib dioper: $active = cuti | lembur | koreksi.
    ---------------------------------------------------------------------
--}}
<nav class="app-tabs" aria-label="Jenis pengajuan">
    <a href="{{ route('employee.leave.index') }}" class="app-tab {{ $active === 'cuti' ? 'is-active' : '' }}"
        @if ($active === 'cuti') aria-current="page" @endif>Izin / Cuti</a>
    <a href="{{ route('employee.overtime.index') }}" class="app-tab {{ $active === 'lembur' ? 'is-active' : '' }}"
        @if ($active === 'lembur') aria-current="page" @endif>Lembur</a>
    <a href="{{ route('employee.attendanceCorrection.index') }}"
        class="app-tab {{ $active === 'koreksi' ? 'is-active' : '' }}"
        @if ($active === 'koreksi') aria-current="page" @endif>Koreksi Presensi</a>
</nav>
