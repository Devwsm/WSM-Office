{{--
    employee/_team-leave-list.blade.php
    ---------------------------------------------------------------------
    Daftar "Jadwal Cuti" di Home (padanan "Upcoming Leave" demo): cuti semua
    karyawan (termasuk milik sendiri, ditandai "Kamu") yang berlangsung /
    akan datang sampai akhir bulan ke-3, dikelompokkan per bulan. Ketuk
    satu baris untuk membuka Kalender Bersama di bulan itu beserta popup
    harinya. Data dari App\Support\TeamLeaves::upcoming(). Kartu
    disembunyikan kalau tidak ada cuti; 5 baris pertama tampil, sisanya
    lewat tombol "Lihat ... lagi".
    ---------------------------------------------------------------------
--}}
@if ($teamLeaves->isNotEmpty())
    @php
        $leaveLimit = 5;
        $leaveIndex = 0;
        $leaveGroups = $teamLeaves->groupBy('group');
        $leaveExtra = max(0, $teamLeaves->count() - $leaveLimit);
    @endphp
    <section class="app-card {{ $class ?? '' }}" id="cuti-tim" x-data="{ all: false }">
        <div class="app-card-head mb-2!">
            <div class="min-w-0">
                <h2 class="app-card-title">Jadwal Cuti</h2>
                <p class="mt-0.5 text-[12px] text-muted">Ketuk untuk lihat detailnya di kalender.</p>
            </div>
            <span class="app-pill is-mint flex-none">🌴 {{ $teamLeaves->count() }} jadwal</span>
        </div>
        <div class="grid gap-2">
            @foreach ($leaveGroups as $rows)
                @php $groupHidden = $leaveIndex >= $leaveLimit; @endphp
                <p @if ($groupHidden) x-show="all" x-cloak @endif
                    class="mt-1.5 text-[11px] font-extrabold uppercase tracking-wide text-muted">
                    {{ $rows->first()['group_label'] }}</p>
                @foreach ($rows as $row)
                    @php
                        $rowHidden = $leaveIndex >= $leaveLimit;
                        $leaveIndex++;
                    @endphp
                    <a href="{{ $row['url'] }}" @if ($rowHidden) x-show="all" x-cloak @endif
                        aria-label="Lihat cuti {{ $row['name'] }} di kalender" class="app-row justify-start!">
                        <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl leading-none"
                            style="background:{{ $row['type_bg'] }}">
                            <span class="text-[17px] font-extrabold"
                                style="color:{{ $row['type_fg'] }}">{{ $row['day'] }}</span>
                            <span class="-mt-2 text-[9px] font-extrabold uppercase opacity-80"
                                style="color:{{ $row['type_fg'] }}">{{ $row['month'] }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <strong class="truncate text-[13.5px]">{{ $row['name'] }}</strong>
                                @if ($row['mine'])
                                    <span
                                        class="rounded-full bg-ink px-1.5 py-0.5 text-[9px] font-extrabold text-white">Kamu</span>
                                @endif
                            </span>
                            <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10.5px] font-extrabold"
                                    style="background:{{ $row['type_bg'] }};color:{{ $row['type_fg'] }}">{{ $row['type'] }}</span>
                                <span class="text-[11.5px] text-muted">{{ $row['range'] }}</span>
                            </span>
                        </span>
                        @if ($row['badge'])
                            <span
                                class="app-pill flex-none {{ $row['ongoing'] ? 'is-mint' : 'is-lemon' }} text-[10.5px]!">{{ $row['badge'] }}</span>
                        @endif
                        <x-icon name="chevron-right" class="h-4 w-4 flex-none text-muted" />
                    </a>
                @endforeach
            @endforeach
        </div>
        @if ($leaveExtra > 0)
            <button type="button" @click="all = !all" class="app-btn is-soft is-block is-sm mt-3"
                x-text="all ? 'Tampilkan lebih sedikit' : 'Lihat {{ $leaveExtra }} lagi'">Lihat {{ $leaveExtra }}
                lagi</button>
        @endif
        {{-- Pengisi dasar kartu: kartu ini memanjang mengikuti kartu kalender di sebelahnya. --}}
        <a href="{{ route('employee.workTracker.calendar') }}" class="app-btn is-soft is-block is-sm app-jadwal-foot">
            <x-icon name="calendar" class="h-3.5 w-3.5" /> Buka Kalender Bersama
        </a>
    </section>
@endif
