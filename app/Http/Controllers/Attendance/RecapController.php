<?php

namespace App\Http\Controllers\Attendance;

use App\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CorrectAttendanceRequest;
use App\Models\Attendance;
use App\Models\AttendanceAbsence;
use App\Models\LeaveRequest;
use App\Models\OfficeSetting;
use App\Models\User;
use App\Support\PrivateFile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * RecapController (Attendance)
 * ---------------------------------------------------------------------
 * Fase 4 — rekap absensi. Dipisah dari namespace Owner/Employee karena
 * dipakai bareng siapa pun yang di-assign modul `people` (dashboard_
 * access) — bukan role tertentu lagi sejak refactor 2026-09-09, lihat
 * routes/web.php grup 'attendance.recap.'.
 *
 * Scope data (scopedUsers() di bawah, TIDAK berubah sejak Fase 4 — cuma
 * gerbang MASUKNYA yang jadi permission-based, ini tetap role-based):
 * - Owner & HRD -> semua karyawan aktif (fungsi HR, HRD perlu lihat
 *   semua walau bukan atasan langsungnya).
 * - Selain itu (termasuk Manajer, atau karyawan biasa yang di-assign
 *   modul `people`) -> diri sendiri + seluruh bawahan turunan (bukan
 *   cuma bawahan langsung), dibangun dari manager_id di memori sama
 *   seperti OrganizationController (jumlah karyawan masih kecil).
 *   Karyawan biasa yang bukan atasan siapa pun otomatis cuma lihat
 *   dirinya sendiri — aman, gak perlu penyesuaian tambahan.
 * ---------------------------------------------------------------------
 */
class RecapController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->query('tanggal', Carbon::today()->toDateString());

        try {
            $date = Carbon::createFromFormat('Y-m-d', $date)->toDateString();
        } catch (\Exception) {
            $date = Carbon::today()->toDateString();
        }

        $users = $this->scopedUsers();
        // Tutup otomatis sesi lupa-pulang milik tim yang belum membuka aplikasi lagi.
        app(\App\Support\AttendanceReconciler::class)->reconcileUsers($users->pluck('id'));
        $attendances = Attendance::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->where('date', $date)
            ->get()
            ->keyBy('user_id');

        // Izin/cuti disetujui yang nyakup tanggal ini — dipetakan per user
        // biar "Belum Absen" nggak salah keliatan buat karyawan yang lagi cuti.
        $leaves = LeaveRequest::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->get()
            ->keyBy('user_id');

        $setting = OfficeSetting::current();

        $rows = $users->map(function (User $user) use ($attendances, $leaves, $setting) {
            $attendance = $attendances->get($user->id);
            $leave = $leaves->get($user->id);

            if (! $attendance && $leave) {
                return [
                    'user' => $user,
                    'attendance' => null,
                    'leave' => $leave,
                    'statusLabel' => $leave->typeLabel(),
                    'badgeClass' => 'badge-wsm-blue',
                ];
            }

            return [
                'user' => $user,
                'attendance' => $attendance,
                'leave' => null,
                'statusLabel' => $attendance ? $attendance->statusLabel($setting) : 'Belum Absen',
                'badgeClass' => $attendance ? $attendance->statusBadgeClass($setting) : 'badge-wsm-gray',
            ];
        });

        $summary = [
            'total' => $rows->count(),
            'hadir' => $rows->filter(fn($r) => $r['attendance'] && in_array($r['attendance']->statusKey($setting), ['hadir', 'sedang_bekerja', 'terlambat', 'kurang_jam_kerja'], true))->count(),
            'terlambat' => $rows->filter(fn($r) => $r['attendance'] && $r['attendance']->statusKey($setting) === 'terlambat')->count(),
            'wfh' => $rows->filter(fn($r) => $r['attendance']?->mode === 'wfh')->count(),
            'izin_cuti' => $rows->filter(fn($r) => $r['leave'] !== null)->count(),
            'belum_absen' => $rows->filter(fn($r) => ! $r['attendance'] && ! $r['leave'])->count(),
        ];

        return view('attendance.recap.index', [
            'rows' => $rows,
            'summary' => $summary,
            'date' => $date,
            'isToday' => $date === Carbon::today()->toDateString(),
        ]);
    }

    public function show(Request $request, User $user)
    {
        $scopedIds = $this->scopedUsers()->pluck('id');
        abort_unless($scopedIds->contains($user->id), 403, 'Kamu tidak punya akses ke absensi karyawan ini.');

        app(\App\Support\AttendanceReconciler::class)->reconcile($user->id);

        $month = $request->query('bulan', Carbon::now()->format('Y-m'));

        try {
            $period = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        } catch (\Exception) {
            $period = Carbon::now()->startOfMonth();
            $month = $period->format('Y-m');
        }

        $rows = Attendance::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$period->copy()->startOfMonth()->toDateString(), $period->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->get();

        // Izin/cuti disetujui yang overlap bulan ini, buat ditampilin di
        // hari-hari yang nggak ada baris attendance-nya (karyawan lagi
        // cuti, wajar nggak absen).
        $leaves = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $period->copy()->endOfMonth())
            ->whereDate('end_date', '>=', $period->copy()->startOfMonth())
            ->orderByDesc('start_date')
            ->get();

        $absences = AttendanceAbsence::query()
            ->with('marker')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$period->copy()->startOfMonth()->toDateString(), $period->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->get();

        $setting = OfficeSetting::current();

        return view('attendance.recap.show', [
            'employee' => $user,
            'rows' => $rows,
            'leaves' => $leaves,
            'absences' => $absences,
            'setting' => $setting,
            'currentMonth' => $month,
            'prevMonth' => $period->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $period->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /**
     * Koreksi absen manual (Manajer/Owner). Cuma edit jam masuk/pulang —
     * kesepakatan Fase 5: BUKAN buat nandain hari itu jadi izin/cuti
     * manual (itu harus lewat alur pengajuan resmi). `original_*`
     * cuma kesisi sekali di koreksi pertama biar karyawan tetap bisa
     * lihat jam aslinya walau dikoreksi berkali-kali.
     */
    /**
     * Selfie absensi (masuk/pulang). Disimpan di disk private; hanya bisa
     * dibuka user yang lolos gate `module:people,view` DAN scope yang sama
     * dengan halaman rekap (`scopedUsers()`): Owner/HRD/Developer semua orang, selain
     * itu diri sendiri + bawahan.
     */
    public function photo(Attendance $attendance, string $type)
    {
        abort_unless(in_array($type, ['masuk', 'pulang'], true), 404);

        $scopedIds = $this->scopedUsers()->pluck('id');
        abort_unless($scopedIds->contains($attendance->user_id), 403, 'Kamu tidak punya akses ke foto absensi karyawan ini.');

        $path = $type === 'masuk' ? $attendance->clock_in_photo : $attendance->clock_out_photo;
        abort_unless($path, 404, 'Foto tidak ada.');

        return PrivateFile::response($path);
    }

    public function correct(CorrectAttendanceRequest $request, Attendance $attendance)
    {
        $scopedIds = $this->scopedUsers()->pluck('id');
        abort_unless($scopedIds->contains($attendance->user_id), 403, 'Kamu tidak punya akses ke absensi karyawan ini.');

        $data = $request->validated();
        $before = [
            'in' => $attendance->clock_in_at?->format('H:i') ?? '—',
            'out' => $attendance->clock_out_at?->format('H:i') ?? '—',
        ];

        if (! empty($data['clock_in_time'])) {
            if ($attendance->original_clock_in_at === null && $attendance->clock_in_at) {
                $attendance->original_clock_in_at = $attendance->clock_in_at;
            }
            $attendance->clock_in_at = $attendance->date->copy()->setTimeFromTimeString($data['clock_in_time']);
        }

        if (! empty($data['clock_out_time'])) {
            if ($attendance->original_clock_out_at === null && $attendance->clock_out_at) {
                $attendance->original_clock_out_at = $attendance->clock_out_at;
            }
            $attendance->clock_out_at = $attendance->date->copy()->setTimeFromTimeString($data['clock_out_time']);
        }

        $attendance->corrected_by = Auth::id();
        $attendance->corrected_at = now();
        $attendance->correction_note = $data['correction_note'];
        $attendance->save();

        AuditLog::record(
            'Absensi dikoreksi manual',
            "Absensi {$attendance->user?->name} tanggal {$attendance->date->translatedFormat('d M Y')}: masuk {$before['in']} → " . ($attendance->clock_in_at?->format('H:i') ?? '—') . ", pulang {$before['out']} → " . ($attendance->clock_out_at?->format('H:i') ?? '—') . ". Alasan: {$attendance->correction_note}",
            Auth::user()
        );

        return back()->with('status', 'Absensi berhasil dikoreksi.');
    }

    /**
     * Daftar user yang boleh dilihat rekapnya oleh user yang lagi login.
     * Logic pemilihan ID dipindah ke User::visibleAttendanceUserIds()
     * (fix 2026-09-23) supaya dipakai bareng oleh Export Rekap Absensi
     * juga — perilaku di halaman ini sendiri TIDAK berubah.
     */
    private function scopedUsers()
    {
        /** @var User $me */
        $me = Auth::user();

        return User::query()
            ->whereIn('id', $me->visibleAttendanceUserIds())
            ->orderBy('name')
            ->get();
    }
}