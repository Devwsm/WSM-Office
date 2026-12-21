<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Model User
 * ---------------------------------------------------------------------
 * Satu tabel untuk SEMUA role (Owner, Developer, Manajer, HRD, Karyawan) — dibedakan
 * lewat kolom `role`. `manager_id` self-reference dipakai untuk org-chart
 * (Fase 2) dan alur approval cuti (Karyawan -> Manajer -> fallback Owner)
 * di Fase 5.
 * ---------------------------------------------------------------------
 */
#[Fillable([
    'name',
    'email',
    'password',
    'must_change_password',
    'role',
    'manager_id',
    'division',
    'job_title',
    'join_date',
    'annual_leave_entitlement',
    'birth_date',
    'salary_base',
    'target_hours_per_day',
    'flat_overtime_rate',
    'work_team',
    'avatar_path',
    'mascot_paths',
    'theme_colors',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Tim kerja (padanan V22_WORK_TEAMS di prototype) — dipakai untuk
     * membatasi project mana yang terlihat di kalender bersama karyawan.
     */
    public const WORK_TEAMS = [
        'management' => 'Management Team',
        'marketing' => 'Marketing Team',
        'ga' => 'GA / Operations',
        'creative' => 'Creative Team',
        'finance' => 'Finance Team',
        'legal' => 'Legal Team',
        'hr' => 'HR / People',
        'other' => 'Other',
    ];

    /**
     * Tebakan tim dari teks divisi + jabatan kalau `work_team` belum diisi
     * (padanan inferWorkTeamV22). Urutan penting: yang pertama cocok menang.
     * Kata pendek (pr, hr) dikunci dengan batas kata supaya "product" atau
     * "program" tidak salah masuk Marketing/HR seperti di regex prototype.
     */
    private const WORK_TEAM_PATTERNS = [
        'marketing' => '/marketing|social media|communication|\\bpr\\b|community/',
        'ga' => '/general affairs|housekeeping|driver|operations|tour|production coordinator/',
        'creative' => '/creative|visual|video|content|copywriter/',
        'finance' => '/finance|account|treasury|tax|royalty/',
        'legal' => '/legal|contract|business affairs|copyright/',
        'hr' => '/\\bhr\\b|people|talent acquisition|culture/',
        'management' => '/management|chief|ceo|coo|general manager|office manager|secretary|admin|executive|commissioner|director/',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'join_date' => 'date',
            'birth_date' => 'date',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            // Monitor Login (2026-10-08) — lihat App\Support\Presence.
            'last_login_at' => 'datetime',
            'last_logout_at' => 'datetime',
            'last_seen_at' => 'datetime',
            // Fase 12 — field payroll (Gaji Pokok/Target Jam/Flat Overtime
            // Rate), ditunda dari Fase 7 sesuai keputusan README.
            'salary_base' => 'float',
            'target_hours_per_day' => 'integer',
            'flat_overtime_rate' => 'float',
            'theme_colors' => 'array',
            'mascot_paths' => 'array',
        ];
    }

    /**
     * Tim kerja efektif: pilihan eksplisit di form karyawan, kalau kosong
     * ditebak dari divisi/jabatan (Owner selalu Management), dan terakhir
     * 'other'.
     */
    public function workTeam(): string
    {
        if ($this->work_team && isset(self::WORK_TEAMS[$this->work_team])) {
            return $this->work_team;
        }

        if ($this->role === 'owner') {
            return 'management';
        }

        $text = mb_strtolower(trim(($this->division ?? '') . ' ' . ($this->job_title ?? '')));

        foreach (self::WORK_TEAM_PATTERNS as $team => $pattern) {
            if ($text !== '' && preg_match($pattern, $text)) {
                return $team;
            }
        }

        return 'other';
    }

    public function workTeamLabel(): string
    {
        return self::WORK_TEAMS[$this->workTeam()];
    }

    /**
     * Warna tampilan pribadi (padanan V22_THEME_DEFAULT di prototype).
     * Key = nama field di form Profile, value = warna dasar WSM (palet "Klasik WSM":
     * krem + hitam; sama dengan variabel `.app-mode` di app.css).
     */
    public const THEME_DEFAULTS = [
        'background' => '#f2efe7',
        'text' => '#101010',
        'primary' => '#101010',
        'success' => '#27c84d',
        'attention' => '#deb92e',
        'danger' => '#f16c61',
        'leave' => '#b4ef4b',
    ];

    /**
     * Template tampilan App Mode. `klasik` = palet WSM (krem + hitam), bawaan semua
     * karyawan sejak 2026-12-21; `candy` = Candy Bento (template Office Manager).
     * Disimpan di theme_colors['template'].
     */
    public const DEFAULT_TEMPLATE = 'klasik';

    public const TEMPLATES = [
        'klasik' => ['label' => 'Klasik WSM', 'note' => 'Bawaan WSM', 'dark' => false],
        'candy' => ['label' => 'Candy Bento', 'note' => 'Template Office Manager', 'dark' => false],
        'midnight' => ['label' => 'Midnight Bento', 'note' => 'Gelap, biru malam', 'dark' => true],
        'espresso' => ['label' => 'Espresso Dark', 'note' => 'Gelap, cokelat hangat', 'dark' => true],
    ];

    /** Warna bawaan tiap template (`klasik` = palet dasar THEME_DEFAULTS). */
    public const THEME_PRESETS = [
        // Palet asli Candy Bento; harus sama dengan `.app-mode.tpl-candy` di app.css.
        'candy' => [
            'background' => '#f0ddf8',
            'text' => '#172b4d',
            'primary' => '#172b4d',
            'success' => '#c0f5bc',
            'attention' => '#f2f79f',
            'danger' => '#b93648',
            'leave' => '#c0f5bc',
        ],
        'klasik' => self::THEME_DEFAULTS,
        // Template gelap (2026-12-19). `text` = `primary` karena di tema gelap warna utama
        // (garis, tombol, judul) adalah warna terang yang sama dengan teks.
        'midnight' => [
            'background' => '#161c2d',
            'text' => '#d3d9e8',
            'primary' => '#d3d9e8',
            'success' => '#86d6ac',
            'attention' => '#e6c677',
            'danger' => '#ee8d96',
            'leave' => '#86d3bd',
        ],
        'espresso' => [
            'background' => '#1e1a17',
            'text' => '#e4dbd0',
            'primary' => '#e4dbd0',
            'success' => '#a9d8a1',
            'attention' => '#e5c47f',
            'danger' => '#e99c8e',
            'leave' => '#b4dcb0',
        ],
    ];

    /** Template yang dipilih user (Klasik WSM kalau belum memilih / nilainya tidak dikenal). */
    public function appTemplate(): string
    {
        $saved = is_array($this->theme_colors) ? ($this->theme_colors['template'] ?? null) : null;

        return is_string($saved) && isset(self::TEMPLATES[$saved]) ? $saved : self::DEFAULT_TEMPLATE;
    }

    /** True kalau template yang dipilih bertema gelap (body dapat class `tpl-dark`). */
    public function isDarkTemplate(): bool
    {
        return self::TEMPLATES[$this->appTemplate()]['dark'] ?? false;
    }

    /**
     * Warna teks yang terbaca di atas warna "Primary" (tombol, tab aktif, kartu member).
     * Primary terang (tema gelap) -> teks gelap; primary gelap -> teks putih.
     */
    public static function onInkColor(string $primaryHex): string
    {
        $hex = ltrim($primaryHex, '#');
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return '#ffffff';
        }

        $channel = fn(string $pair): float => hexdec($pair) / 255;
        $linear = fn(float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        $luminance = 0.2126 * $linear($channel(substr($hex, 0, 2)))
            + 0.7152 * $linear($channel(substr($hex, 2, 2)))
            + 0.0722 * $linear($channel(substr($hex, 4, 2)));

        return $luminance > 0.4 ? '#0d1020' : '#ffffff';
    }

    /** Warna efektif: pilihan tersimpan (yang valid) menimpa warna bawaan template. */
    public function themeColors(): array
    {
        $saved = is_array($this->theme_colors) ? $this->theme_colors : [];
        $colors = self::THEME_PRESETS[$this->appTemplate()];

        foreach ($colors as $key => $default) {
            $value = $saved[$key] ?? null;
            if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                $colors[$key] = strtolower($value);
            }
        }

        return $colors;
    }

    /**
     * Deklarasi CSS untuk <body> layout karyawan. Warna Primary menimpa
     * token `ink` (tombol hitam, tab aktif, logo), Main Text jadi `color`
     * body. Aman dipasang langsung ke atribut style: semua nilai sudah
     * lolos regex hex 6 digit di themeColors().
     */
    public function themeStyle(): string
    {
        $c = $this->themeColors();

        return "--color-cream:{$c['background']};--color-ink:{$c['primary']};"
            . "--color-brand-green:{$c['success']};--color-brand-yellow:{$c['attention']};"
            . "--color-brand-red:{$c['danger']};--color-brand-lime:{$c['leave']};"
            . '--color-on-ink:' . self::onInkColor($c['primary']) . ";color:{$c['text']};";
    }

    /** True kalau user sudah menyimpan warna yang berbeda dari bawaan. */
    public function hasCustomTheme(): bool
    {
        return $this->themeColors() !== self::THEME_PRESETS[$this->appTemplate()];
    }

    /** Foto profil tersimpan di disk private, keluar lewat route `avatar.show`. */
    public function hasAvatar(): bool
    {
        return filled($this->avatar_path);
    }

    /**
     * Maskot attendance: 5 mood (pose) yang berganti menurut jam WIB di kartu absen Home.
     * Bawaan = sprite WSM (x/w = posisi & lebar bingkai di public/aset/wos-mood.webp, 2048 px).
     * Tiap mood boleh diganti gambar buatan sendiri (users.mascot_paths[mood], disk private);
     * mood yang tidak diganti tetap memakai bawaan. Urutan = urutan di sprite.
     */
    public const MASCOT_MOODS = [
        'kerja' => ['label' => 'Fokus kerja', 'time' => 'Sebelum 12.00', 'x' => 0, 'w' => 434],
        'makan' => ['label' => 'Lunch break', 'time' => '12.00 – 13.00', 'x' => 434, 'w' => 394],
        'riset' => ['label' => 'Riset & kerja', 'time' => '13.00 – 15.00', 'x' => 828, 'w' => 400],
        'deadline' => ['label' => 'Deadline mode', 'time' => '15.00 – 17.00', 'x' => 1228, 'w' => 412],
        'pulang' => ['label' => 'Siap pulang', 'time' => 'Setelah 17.00', 'x' => 1640, 'w' => 408],
    ];

    /** Mood yang sedang tampil sekarang (jam Jakarta). Harus sama dengan moodMascot di attendance.js. */
    public static function mascotMoodAt(?Carbon $at = null): string
    {
        $at = ($at ?? now())->copy()->setTimezone('Asia/Jakarta');
        $minutes = $at->hour * 60 + $at->minute;

        return match (true) {
            $minutes < 720 => 'kerja',
            $minutes < 780 => 'makan',
            $minutes < 900 => 'riset',
            $minutes < 1020 => 'deadline',
            default => 'pulang',
        };
    }

    /** Path gambar buatan sendiri untuk satu mood (null = pakai bawaan). */
    public function mascotPath(string $mood): ?string
    {
        $path = is_array($this->mascot_paths) ? ($this->mascot_paths[$mood] ?? null) : null;

        return filled($path) && isset(self::MASCOT_MOODS[$mood]) ? $path : null;
    }

    /** True kalau minimal satu mood memakai gambar buatan sendiri (atau mood tertentu kalau diisi). */
    public function hasMascot(?string $mood = null): bool
    {
        if ($mood !== null) {
            return $this->mascotPath($mood) !== null;
        }

        return collect(array_keys(self::MASCOT_MOODS))->contains(fn(string $key) => $this->mascotPath($key) !== null);
    }

    public function mascotUrl(string $mood): ?string
    {
        if (! $this->hasMascot($mood)) {
            return null;
        }

        // `v` hanya pemecah cache browser saat maskot diganti.
        return route('employee.profile.mascot.show', ['mood' => $mood, 'v' => $this->updated_at?->timestamp]);
    }

    /** Konfigurasi untuk Alpine `moodMascot` (urut sesuai sprite): label, posisi bingkai, dan URL kustom. */
    public function mascotConfig(): array
    {
        return collect(self::MASCOT_MOODS)
            ->map(fn(array $mood, string $key) => [
                'key' => $key,
                'label' => $mood['label'],
                'x' => $mood['x'],
                'w' => $mood['w'],
                'url' => $this->mascotUrl($key),
            ])
            ->values()
            ->all();
    }

    public function avatarUrl(): ?string
    {
        if (! $this->hasAvatar()) {
            return null;
        }

        // `v` hanya pemecah cache browser saat foto diganti.
        return route('avatar.show', ['user' => $this->id, 'v' => $this->updated_at?->timestamp]);
    }

    public function initial(): string
    {
        return strtoupper(mb_substr(trim($this->name ?? '') ?: '?', 0, 1));
    }

    /** Kelompok tim custom yang diikuti user ini. */
    public function teamGroups(): BelongsToMany
    {
        return $this->belongsToMany(TeamGroup::class, 'team_group_user');
    }

    /** Owner dan Developer melihat semua project (sama seperti akses dashboard mereka). */
    public function seesAllWork(): bool
    {
        return in_array($this->role, ['owner', 'developer'], true);
    }

    /** Atasan langsung user ini (null kalau langsung di bawah Owner). */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** Bawahan langsung user ini. */
    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** Fase 9 — project yang user ini jadi Project Lead-nya. */
    public function leadProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'lead_employee_id');
    }

    /** Fase 9 — item tracker yang PIC-nya user ini. */
    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class, 'pic_employee_id');
    }

    /** Fase 10 — KPI milik user ini. */
    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class, 'employee_id');
    }

    /** Fase 11 — dokumen kontrak kerja user ini. */
    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class, 'employee_id');
    }

    /** Fase 12 — histori payroll user ini per bulan. */
    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    /** Baris dashboard_access milik user ini (kosong buat Owner — lihat accessLevel()). */
    public function dashboardAccess(): HasMany
    {
        return $this->hasMany(DashboardAccess::class);
    }

    /**
     * Level akses user ini ke satu modul: 'none' | 'view' | 'manage'.
     * Owner SENGAJA di-hardcode 'manage' di semua modul di sini (bukan
     * disimpan sebagai baris di DB) — biar Owner baru otomatis
     * full-access tanpa perlu seed ulang tabel dashboard_access.
     */
    public function accessLevel(string $module): string
    {
        if ($this->isOwner()) {
            return 'manage';
        }

        return $this->dashboardAccess->firstWhere('module', $module)?->level ?? 'none';
    }

    public function canViewModule(string $module): bool
    {
        return $this->accessLevel($module) !== 'none';
    }

    public function canManageModule(string $module): bool
    {
        return $this->accessLevel($module) === 'manage';
    }

    /** Dipakai buat nampilin/nyembunyiin tombol "Dashboard" di app-mobile. */
    public function hasAnyDashboardAccess(): bool
    {
        return $this->isOwner() || $this->isDeveloper() || $this->dashboardAccess->isNotEmpty();
    }

    /** Total hari cuti tahunan yang sudah TERPAKAI (status disetujui aja — pending/ditolak/dibatalkan nggak motong). */
    public function usedAnnualLeaveDays(): int
    {
        return (int) $this->leaveRequests()
            ->where('type', LeaveRequest::QUOTA_TYPE)
            ->where('status', 'disetujui')
            ->sum('work_days');
    }

    public function remainingAnnualLeaveDays(): int
    {
        return max(0, (int) $this->annual_leave_entitlement - $this->usedAnnualLeaveDays());
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isManajer(): bool
    {
        return $this->role === 'manajer';
    }

    public function isHrd(): bool
    {
        return $this->role === 'hrd';
    }

    /**
     * Developer = akses Tingkat 2: area /owner (kecuali Dashboard Access),
     * lihat absensi semua orang di Rekap, kelola karyawan non-Owner, dan
     * reset password non-Owner. Hak modul dashboard-nya tetap datang dari
     * tabel `dashboard_access` (bukan hard-code seperti Owner).
     */
    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    /** Boleh masuk area `/owner/*` (kecuali Dashboard Access yang khusus Owner). */
    public function isOwnerOrDeveloper(): bool
    {
        return $this->isOwner() || $this->isDeveloper();
    }

    /**
     * ID user yang absensinya boleh dilihat oleh user ini.
     * Dipakai bareng oleh Rekap Absensi (RecapController::scopedUsers(),
     * TIDAK berubah perilakunya) dan Export Rekap Absensi
     * (AttendanceRecapExport, fix 2026-09-23 — sebelumnya export
     * membaca SEMUA karyawan tanpa scope, beda dari halaman Rekapnya
     * sendiri yang sudah dibatasi).
     *
     * - Owner, HRD, Developer -> semua karyawan.
     * - Selain itu (termasuk Manajer, atau karyawan biasa yang
     *   di-assign modul `people`) -> diri sendiri + seluruh bawahan
     *   turunan (bukan cuma bawahan langsung).
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function visibleAttendanceUserIds(): \Illuminate\Support\Collection
    {
        if ($this->isOwner() || $this->isHrd() || $this->isDeveloper()) {
            return static::query()->pluck('id');
        }

        $all = static::query()->get(['id', 'manager_id']);
        $byManager = $all->groupBy('manager_id');

        $ids = collect([$this->id]);
        $queue = [$this->id];

        while ($queue) {
            $currentId = array_shift($queue);
            foreach ($byManager->get($currentId, collect()) as $child) {
                if (! $ids->contains($child->id)) {
                    $ids->push($child->id);
                    $queue[] = $child->id;
                }
            }
        }

        return $ids;
    }

    /** Daftar role beserta labelnya (urutan = urutan di dropdown). */
    public const ROLE_LABELS = [
        'karyawan' => 'Karyawan',
        'manajer' => 'Manajer',
        'hrd' => 'HRD',
        'developer' => 'Developer',
        'owner' => 'Owner',
    ];

    /**
     * Boleh membuat/mengubah/menonaktifkan/mengaktifkan kembali akun
     * `$target` lewat menu Karyawan? Owner boleh semuanya; Developer boleh
     * semua akun KECUALI akun Owner; role lain tidak boleh sama sekali.
     */
    public function canManageAccount(User $target): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return $this->isDeveloper() && ! $target->isOwner();
    }

    /**
     * Boleh mereset password akun `$target` lewat dashboard IT (gerbang
     * modul `it` dicek terpisah di route)? Tidak boleh mereset akun sendiri
     * (pakai Profil). Akun Owner hanya oleh Owner lain atau Developer
     * (Developer jadi jalur pemulihan kalau Owner lupa password dan tidak
     * ada Owner lain yang bisa mereset). Akun Developer hanya oleh Owner
     * atau Developer lain. Pemegang akses IT biasa tidak boleh menyentuh
     * akun Owner maupun Developer, supaya tidak bisa menaikkan dirinya.
     */
    public function canResetPasswordOf(User $target): bool
    {
        if ($this->is($target)) {
            return false;
        }

        if ($this->isOwner()) {
            return true;
        }

        if ($target->isOwner()) {
            return $this->isDeveloper();
        }

        if ($target->isDeveloper()) {
            return $this->isDeveloper();
        }

        return true;
    }

    /**
     * Role yang boleh DIPILIH user ini saat membuat/mengubah akun.
     * Owner: semua. Developer: Karyawan/Manajer/HRD saja, tidak boleh
     * membuat Owner atau Developer baru (kecuali mempertahankan role
     * Developer milik akun yang sedang diedit).
     *
     * @return list<string>
     */
    public function assignableRoles(?User $target = null): array
    {
        if ($this->isOwner()) {
            return array_keys(self::ROLE_LABELS);
        }

        if (! $this->isDeveloper()) {
            return [];
        }

        $roles = ['karyawan', 'manajer', 'hrd'];

        if ($target?->isDeveloper()) {
            $roles[] = 'developer';
        }

        return $roles;
    }

    /** Label role yang enak dibaca (dipakai di badge tabel karyawan). */
    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? 'Karyawan';
    }

    /**
     * App Mode quick win (2026-09-09) — kartu Milestones di Home.
     * Padanan `birthdayInfo(emp)` di prototype (`occurrenceInfo`,
     * kind='birthday'). Null kalau `birth_date` belum diisi Owner di
     * Master Karyawan (kolomnya sudah ada sejak Fase 2, cuma belum
     * dipakai buat ini).
     *
     * @return array{date: Carbon, days: int, years: null}|null
     */
    public function nextBirthdayOccurrence(): ?array
    {
        return $this->nextAnnualOccurrence($this->birth_date, false);
    }

    /**
     * Padanan `anniversaryInfo(emp)` di prototype — tanggal kerja
     * berikutnya + sudah tahun ke berapa. Null kalau `join_date` belum
     * diisi.
     *
     * @return array{date: Carbon, days: int, years: int}|null
     */
    public function nextWorkAnniversaryOccurrence(): ?array
    {
        return $this->nextAnnualOccurrence($this->join_date, true);
    }

    /**
     * Cari kejadian tahunan terdekat (tahun ini atau tahun depan) dari
     * bulan+tanggal `$source` — tahun aslinya diabaikan kecuali buat
     * hitung `years` pas anniversary. 29 Februari di tahun non-kabisat
     * digeser ke 28 Februari, sama seperti `occurrenceInfo()` di
     * prototype (`candidate.setDate(0)`).
     */
    private function nextAnnualOccurrence(?Carbon $source, bool $isAnniversary): ?array
    {
        if (! $source) {
            return null;
        }

        $today = Carbon::today();

        $buildFor = function (int $year) use ($source) {
            try {
                return Carbon::create($year, $source->month, $source->day);
            } catch (\Exception) {
                return Carbon::create($year, $source->month, 1)->endOfMonth();
            }
        };

        $next = $buildFor($today->year);

        if ($isAnniversary) {
            // Belum genap 1 tahun sejak join_date -> anniversary pertama
            // dulu, bukan tanggal bulan-ini/tahun-ini yang mungkin masih
            // di masa lalu.
            $firstAnniversary = $source->copy()->addYear();
            if ($today->lt($firstAnniversary)) {
                $next = $firstAnniversary;
            } elseif ($next->lt($today)) {
                $next = $buildFor($today->year + 1);
            }
        } elseif ($next->lt($today)) {
            $next = $buildFor($today->year + 1);
        }

        return [
            'date' => $next,
            'days' => $today->diffInDays($next),
            'years' => $isAnniversary ? max(1, $next->year - $source->year) : null,
        ];
    }

    /**
     * Label "lama bekerja" (mis. "2 tahun 3 bulan 10 hari"). Padanan
     * `serviceDuration()` di prototype. Null kalau `join_date` belum
     * diisi atau masih tanggal di masa depan.
     */
    public function serviceDurationLabel(): ?string
    {
        if (! $this->join_date || Carbon::today()->lt($this->join_date)) {
            return null;
        }

        $diff = $this->join_date->diff(Carbon::today());

        $parts = [];
        if ($diff->y > 0) {
            $parts[] = "{$diff->y} tahun";
        }
        if ($diff->m > 0 || $diff->y > 0) {
            $parts[] = "{$diff->m} bulan";
        }
        $parts[] = "{$diff->d} hari";

        return implode(' ', $parts);
    }
}