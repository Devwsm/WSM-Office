<?php

namespace App\Support;

use App\Models\LeaveRequest;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * TeamLeaves
 * ---------------------------------------------------------------------
 * 2026-12-08 — Data "cuti tim" untuk dua tempat:
 * - Home App Mode: daftar cuti yang sedang atau akan berlangsung ({@see self::upcoming()});
 *   tiap baris menuju Kalender Bersama di bulan cuti itu dan membuka popup harinya.
 * - Kalender Bersama (/app/kalender-tim): cuti per tanggal beserta alasannya, jadi
 *   popup info ({@see self::byDate()}).
 *
 * Aturan tampil (sama untuk SEMUA karyawan, apa pun akses dashboard-nya):
 * - hanya cuti berstatus `disetujui` bertipe cuti_tahunan / izin_pribadi. Izin sakit,
 *   "lainnya", dan pengajuan yang belum/tidak disetujui TIDAK pernah ikut;
 * - cuti milik sendiri ikut tampil, ditandai `mine`;
 * - cuti yang melewati batas bulan dihitung di tiap tanggal yang dilaluinya;
 * - alasan cuti hanya dikirim ke Kalender Bersama (popup info), tidak ke daftar di Home;
 * - tiap jenis cuti punya warna badge sendiri (hijau = Cuti Tahunan, ungu = Izin Pribadi).
 * ---------------------------------------------------------------------
 */
final class TeamLeaves
{
    /** Tipe cuti yang boleh diumumkan ke seluruh tim. */
    public const TYPES = ['cuti_tahunan', 'izin_pribadi'];

    /** Daftar di Home mencakup cuti sampai akhir bulan ke-(1 + ini) dari bulan ini. */
    public const MONTHS_AHEAD = 2;

    /**
     * Warna badge per jenis cuti supaya bedanya langsung kelihatan: bg = latar lembut,
     * fg = warna teks/penanda, line = garis tepi. Dipakai Home dan popup Kalender Bersama.
     */
    private const TONES = [
        'cuti_tahunan' => ['bg' => '#e3f5e7', 'fg' => '#1f6b34', 'line' => '#a8d9b3'],
        'izin_pribadi' => ['bg' => '#efe7fb', 'fg' => '#5b3aa8', 'line' => '#c9b6f0'],
    ];

    /** Cuti yang boleh diumumkan: disetujui + tipe yang diizinkan, lengkap dengan nama orangnya. */
    private static function visible(): Builder
    {
        return LeaveRequest::query()
            ->with('user:id,name')
            ->where('status', 'disetujui')
            ->whereIn('type', self::TYPES);
    }

    private static function rangeLabel(Carbon $from, Carbon $to): string
    {
        return $from->isSameDay($to)
            ? $from->translatedFormat('d M')
            : $from->translatedFormat('d M') . ' – ' . $to->translatedFormat('d M');
    }

    /** @return array{type_bg:string, type_fg:string, type_line:string} */
    private static function tone(string $type): array
    {
        $tone = self::TONES[$type] ?? self::TONES['cuti_tahunan'];

        return ['type_bg' => $tone['bg'], 'type_fg' => $tone['fg'], 'type_line' => $tone['line']];
    }

    /**
     * Daftar untuk Home: cuti yang masih berlangsung atau akan datang (sampai akhir
     * bulan ke-3), berurutan menurut tanggal mulai. Tanpa alasan cuti.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function upcoming(CarbonInterface $today, int $viewerId): Collection
    {
        $today = Carbon::instance($today)->startOfDay();
        $until = $today->copy()->addMonths(self::MONTHS_AHEAD)->endOfMonth();

        return self::visible()
            ->whereDate('end_date', '>=', $today->toDateString())
            ->whereDate('start_date', '<=', $until->toDateString())
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->filter(fn(LeaveRequest $leave) => $leave->user !== null)
            ->map(function (LeaveRequest $leave) use ($today, $viewerId) {
                $start = Carbon::instance($leave->start_date)->startOfDay();
                $end = Carbon::instance($leave->end_date)->startOfDay();
                $ongoing = $start->lte($today);
                // Yang sedang berlangsung membuka hari ini; yang akan datang membuka hari pertamanya.
                $target = $ongoing ? $today->copy() : $start->copy();
                $daysAway = (int) $today->diffInDays($start, false);

                return [
                    'name' => $leave->user->name,
                    'type' => $leave->typeLabel(),
                    'range' => self::rangeLabel($start, $end),
                    'mine' => (int) $leave->user_id === $viewerId,
                    'ongoing' => $ongoing,
                    'badge' => match (true) {
                        $ongoing => 'Sedang cuti',
                        $daysAway === 1 => 'Besok',
                        $daysAway <= 7 => $daysAway . ' hari lagi',
                        default => null,
                    },
                    'day' => $start->day,
                    'month' => $start->translatedFormat('M'),
                    'group' => $target->format('Y-m'),
                    'group_label' => $target->translatedFormat('F Y'),
                    'url' => route('employee.workTracker.calendar', ['month' => $target->format('Y-m')])
                        . '#hari-' . $target->toDateString(),
                ] + self::tone($leave->type);
            })
            ->values();
    }

    /**
     * Untuk Kalender Bersama: siapa yang cuti di tiap tanggal pada rentang $from–$to, lengkap
     * dengan alasannya (isi popup info). $onlyUserId (filter PIC) menyempitkan ke satu orang.
     *
     * @return array<string, list<array<string, mixed>>> tanggal (Y-m-d) => daftar orang
     */
    public static function byDate(CarbonInterface $from, CarbonInterface $to, int $viewerId, ?int $onlyUserId = null): array
    {
        $from = Carbon::instance($from)->startOfDay();
        $to = Carbon::instance($to)->startOfDay();
        $days = [];

        $leaves = self::visible()
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->when($onlyUserId, fn(Builder $q) => $q->where('user_id', $onlyUserId))
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        foreach ($leaves as $leave) {
            if (! $leave->user) {
                continue;
            }

            $start = Carbon::instance($leave->start_date)->startOfDay();
            $end = Carbon::instance($leave->end_date)->startOfDay();
            $reason = trim((string) $leave->reason);
            $person = [
                'name' => $leave->user->name,
                'type' => $leave->typeLabel(),
                'range' => self::rangeLabel($start, $end),
                'reason' => $reason !== '' ? $reason : null,
                'mine' => (int) $leave->user_id === $viewerId,
            ] + self::tone($leave->type);

            for ($d = $start->copy()->max($from); $d->lte($end->copy()->min($to)); $d->addDay()) {
                $days[$d->toDateString()][] = $person;
            }
        }

        foreach ($days as &$people) {
            usort($people, fn(array $a, array $b) => strcmp($a['name'], $b['name']));
        }
        unset($people);

        return $days;
    }
}