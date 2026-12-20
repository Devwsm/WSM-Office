{{--
    employee/overtime/index.blade.php
    ---------------------------------------------------------------------
    Fase 7 — ajukan Lembur + riwayat pengajuan sendiri. Struktur & style
    SENGAJA disamain persis employee/leave/index.blade.php (Fase 5) biar
    konsisten — cuma field-nya lebih simpel (1 tanggal, bukan rentang).
        2026-12-18 — App Mode v3: tab Request + kartu info jam lembur.
    ---------------------------------------------------------------------
--}}
@extends('layouts.employee', ['title' => 'Lembur', 'navActive' => 'lembur'])

@section('content')
    <div>
        <h1 class="app-page-title">Request</h1>
        <p class="app-page-sub">Pengajuan pribadi — diajukan ke atasan langsung kamu, atau Owner kalau kamu gak punya
            atasan.</p>
    </div>
    @include('employee._request-tabs', ['active' => 'lembur'])
    <div class="app-split">
        <div class="grid content-start gap-4">
            <div class="app-card is-lemon app-deco">
                <span class="app-label">Pengajuan Lembur</span>
                <p class="mt-2 text-[13px] leading-relaxed">Lembur yang disetujui bikin jam kerja hari itu gak kena batas
                    window
                    kerja normal (09:30–20:00) &amp; gak dihitung "Kurang Jam Kerja".</p>
            </div>
            {{-- Form ajukan --}}
            <div class="app-card">
                <p class="app-label mb-4">Ajukan Baru</p>
                <form method="POST" action="{{ route('employee.overtime.store') }}" class="grid gap-3">
                    @csrf
                    <div>
                        <label class="field-label-wsm mb-1.5" for="ot-date">Tanggal lembur</label>
                        <input id="ot-date" type="date" name="date" min="{{ now()->toDateString() }}"
                            class="input-wsm" required>
                    </div>
                    <div>
                        <label class="field-label-wsm mb-1.5" for="ot-reason">Alasan lembur</label>
                        <textarea id="ot-reason" name="reason" rows="3" placeholder="Alasan lembur..." class="input-wsm" required></textarea>
                    </div>
                    <button type="submit" class="btn-wsm-black w-full">
                        Kirim Pengajuan
                    </button>
                </form>
            </div>

        </div>
        <div class="grid content-start gap-3">
            {{-- Riwayat --}}
            <p class="app-label -mb-1 mt-2">Riwayat Pengajuan</p>
            @if ($rows->isEmpty())
                <div class="app-card text-center">
                    <p class="text-[13px] text-muted">Belum ada pengajuan lembur.</p>
                </div>
            @else
                <div class="grid gap-2.5">
                    @foreach ($rows as $row)
                        <div class="app-row block!" x-data="{ showCancel: false }">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <strong
                                        class="block text-[14px] font-extrabold">{{ $row->date->translatedFormat('d M Y') }}</strong>
                                    <p class="mt-1.5 text-[13px] text-ink">{{ $row->reason }}</p>

                                    @if ($row->status === 'ditolak' && $row->decision_note)
                                        <p class="mt-2 rounded-xl app-alert border p-2.5 text-[12px]">
                                            <strong>Alasan ditolak:</strong> {{ $row->decision_note }}
                                        </p>
                                    @endif
                                    @if ($row->status === 'dibatalkan')
                                        <p class="mt-2 rounded-xl bg-(--app-soft) p-2.5 text-[12px] text-ink/80">
                                            <strong>Dibatalkan oleh {{ $row->canceller?->name ?? '-' }}:</strong>
                                            {{ $row->cancellation_reason }}
                                        </p>
                                    @endif
                                    @if ($row->status === 'disetujui')
                                        <p class="mt-1.5 text-[12px] text-muted">Disetujui oleh
                                            {{ $row->approver?->name ?? '-' }}</p>
                                    @endif
                                </div>
                                <span class="{{ $row->statusBadgeClass() }} flex-none">{{ $row->statusLabel() }}</span>
                            </div>

                            @if ($row->isCancellable())
                                <div class="mt-3 border-t border-ink/10 pt-3">
                                    <button type="button" x-show="!showCancel" @click="showCancel = true"
                                        class="text-[12px] font-extrabold text-brand-red">
                                        Batalkan pengajuan
                                    </button>
                                    <form x-show="showCancel" method="POST"
                                        action="{{ route('employee.overtime.cancel', $row) }}" class="grid gap-2"
                                        data-confirm="Pengajuan lembur ini akan dibatalkan dan gak bisa diaktifkan lagi."
                                        data-confirm-title="Batalkan pengajuan?" data-confirm-button="Ya, batalkan"
                                        data-confirm-danger="1">
                                        @csrf
                                        <textarea name="cancellation_reason" rows="2" placeholder="Alasan pembatalan..." class="input-wsm" required></textarea>
                                        <div class="flex gap-2">
                                            <button type="button" @click="showCancel = false"
                                                class="btn-wsm-white py-2! text-xs!">Batal</button>
                                            <button type="submit" class="btn-wsm-red py-2! text-xs!">Ya, Batalkan
                                                Pengajuan</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
