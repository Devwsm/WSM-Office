{{--
    employee/_team-leave-list.blade.php
    ---------------------------------------------------------------------
    2026-12-08 — Daftar "Jadwal Cuti" di Home. Semua karyawan melihat cuti semua orang
    (termasuk miliknya, ditandai "Kamu") yang sedang atau akan berlangsung sampai
    akhir bulan ke-3, dikelompokkan per bulan. Ketuk satu baris untuk membuka
    Kalender Bersama di bulan cuti itu, langsung dengan popup info harinya
    (alasan cuti ada di popup itu, bukan di daftar ini).

    Jenis cuti dibedakan lewat badge berwarna (hijau = Cuti Tahunan, ungu = Izin Pribadi).

    Data dari App\Support\TeamLeaves::upcoming(). Kartu disembunyikan kalau tidak
    ada cuti. Lima baris pertama tampil, sisanya lewat tombol "Lihat ... lagi".
    ---------------------------------------------------------------------
--}}
@if ($teamLeaves->isNotEmpty())
    @php
        $leaveLimit = 5;
        $leaveIndex = 0;
        $leaveGroups = $teamLeaves->groupBy('group');
        $leaveExtra = max(0, $teamLeaves->count() - $leaveLimit);
    @endphp
    <div class="app-card" id="cuti-tim" x-data="{ all: false }">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="app-label">Jadwal Cuti</p>
                <p class="mt-1 text-[11px] text-muted">Ketuk untuk lihat detailnya di kalender.</p>
            </div>
            <span class="flex-none rounded-full bg-[#eaf6ea] px-2.5 py-1 text-[10px] font-extrabold text-[#2b6a38]">
                🌴 {{ $teamLeaves->count() }} jadwal
            </span>
        </div>

        <div class="mt-3 grid gap-2">
            @foreach ($leaveGroups as $rows)
                @php $groupHidden = $leaveIndex >= $leaveLimit; @endphp
                <p @if ($groupHidden) x-show="all" x-cloak @endif
                    class="mt-1 text-[10px] font-black uppercase tracking-wide text-muted">
                    {{ $rows->first()['group_label'] }}</p>

                @foreach ($rows as $row)
                    @php
                        $rowHidden = $leaveIndex >= $leaveLimit;
                        $leaveIndex++;
                    @endphp
                    <a href="{{ $row['url'] }}" @if ($rowHidden) x-show="all" x-cloak @endif
                        aria-label="Lihat cuti {{ $row['name'] }} di kalender"
                        class="flex items-center gap-3 rounded-2xl border border-line bg-white p-2.5 transition hover:bg-cream active:scale-[0.99]">
                        <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl leading-none"
                            style="background:{{ $row['type_bg'] }}">
                            <span class="text-[17px] font-black text-ink">{{ $row['day'] }}</span>
                            <span
                                class="-mt-2 text-[9px] font-extrabold uppercase text-[#5e5951]">{{ $row['month'] }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <strong class="truncate text-[13px] text-ink">{{ $row['name'] }}</strong>
                                @if ($row['mine'])
                                    <span
                                        class="rounded-full bg-ink px-1.5 py-0.5 text-[9px] font-extrabold text-white">Kamu</span>
                                @endif
                            </span>
                            <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                                    style="background:{{ $row['type_bg'] }};color:{{ $row['type_fg'] }}">{{ $row['type'] }}</span>
                                <span class="text-[11px] text-muted">{{ $row['range'] }}</span>
                            </span>
                        </span>
                        @if ($row['badge'])
                            <span
                                class="flex-none rounded-full px-2 py-1 text-[10px] font-extrabold {{ $row['ongoing'] ? 'bg-[#e1f5e4] text-[#1f6b34]' : 'bg-[#fff0bd] text-[#6b4a00]' }}">{{ $row['badge'] }}</span>
                        @endif
                        <span class="flex-none text-base font-black text-muted" aria-hidden="true">›</span>
                    </a>
                @endforeach
            @endforeach
        </div>

        @if ($leaveExtra > 0)
            <button type="button" @click="all = !all"
                class="mt-3 w-full rounded-2xl bg-cream py-2.5 text-[11px] font-extrabold text-ink transition hover:bg-[#ece7dd]"
                x-text="all ? 'Tampilkan lebih sedikit' : 'Lihat {{ $leaveExtra }} lagi'">Lihat {{ $leaveExtra }}
                lagi</button>
        @endif
    </div>
@endif
