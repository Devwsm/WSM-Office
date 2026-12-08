<?php

/**
 * config/page_guides.php
 * ---------------------------------------------------------------------
 * Panduan halaman dashboard (tombol "? Panduan" di kanan bawah layout
 * `layouts.app`, lihat resources/views/partials/page-guide.blade.php).
 *
 * Dua bagian:
 *
 * 1. `routes` — peta NAMA ROUTE -> kunci panduan. Pola boleh pakai `*`
 *    (dicocokkan dengan Str::is), urutan dicek dari atas, yang pertama
 *    cocok menang. Halaman yang route-nya tidak ada di sini simply tidak
 *    punya tombol panduan (bukan error). Halaman baru? Tambah 1 baris di
 *    sini + 1 entri di `guides`, TIDAK perlu menyentuh view-nya.
 *    (Alternatif: view boleh memaksa panduan tertentu lewat
 *    `@extends('layouts.app', ['pageGuide' => 'kunci'])`.)
 *
 * 2. `guides` — isi panduan per kunci:
 *    - title    : judul modal
 *    - summary  : 1-2 kalimat "halaman ini untuk apa"
 *    - access   : (opsional) 'owner' -> label "Khusus Owner";
 *                 'owner-developer' -> label "Owner & Developer"; atau nama
 *                 modul dashboard_access (mis. 'work') -> label dinamis
 *                 "Akses kamu: Manage/View" sesuai user yang login
 *    - sections : heading => daftar butir. Butir = string biasa, atau
 *                 [label, penjelasan] (label ditebalkan). Semua teks
 *                 di-escape saat dirender, jadi JANGAN pakai HTML di sini.
 *
 * Teks sengaja berbahasa Indonesia (penjelasan fitur = teks yang rawan
 * salah paham); nama fitur ditulis persis seperti label di UI.
 * ---------------------------------------------------------------------
 */

return [

    'routes' => [
        // --- Area Owner ---
        'owner.dashboard' => 'owner-dashboard',
        'owner.contact-messages.index' => 'contact-messages',
        'owner.organization' => 'organization',
        'owner.employees.index' => 'employees',
        'owner.employees.create' => 'employee-form',
        'owner.employees.edit' => 'employee-form',
        'owner.employees.access.edit' => 'employee-access',
        'owner.office-settings.edit' => 'office-settings',
        'owner.team-groups.index' => 'team-groups',

        // --- Manajer (Team Overview, README #40) ---
        'manajer.team.attendance' => 'team-attendance',
        'manajer.team.work' => 'team-work',

        // --- Hub modul ---
        'dashboard.index' => 'module-hub',

        // --- Work Control ---
        'dashboard.work.index' => 'memo-forum',
        'dashboard.work.create' => 'memo-form',
        'dashboard.work.edit' => 'memo-form',
        'dashboard.work.projects.*' => 'work-projects',
        'dashboard.work.tracker.projects.sync.*' => 'work-project-sync',
        'dashboard.work.tracker.*' => 'work-tracker',
        'dashboard.work.calendar' => 'timeline-calendar',
        'dashboard.work.meetings.index' => 'meetings',
        'dashboard.work.meetings.create' => 'meeting-form',
        'dashboard.work.meetings.edit' => 'meeting-form',
        'dashboard.work.meetings.show' => 'meeting-detail',

        // --- HR Admin ---
        'attendance.recap.index' => 'attendance-recap',
        'attendance.recap.show' => 'attendance-detail',
        'approval.leave.index' => 'approval-leave',
        'approval.overtime.index' => 'approval-overtime',
        'approval.attendanceCorrection.index' => 'approval-correction',
        'dashboard.kpi.index' => 'kpi',
        'dashboard.kpi.create' => 'kpi-form',
        'dashboard.kpi.edit' => 'kpi-form',
        'dashboard.contracts.index' => 'contracts',
        'dashboard.contracts.create' => 'contract-form',
        'dashboard.contracts.edit' => 'contract-form',
        'dashboard.payroll.index' => 'payroll',
        'dashboard.payroll.show' => 'payroll-detail',

        // --- Finance, Royalty, Legal ---
        'dashboard.budget.index' => 'budget',
        'dashboard.budget.create' => 'budget-form',
        'dashboard.budget.edit' => 'budget-form',
        'dashboard.budget.fund.edit' => 'budget-fund',
        'dashboard.budget.categories.access' => 'budget-access',
        'dashboard.royalty.index' => 'royalty',
        'dashboard.royalty.create' => 'royalty-form',
        'dashboard.royalty.edit' => 'royalty-form',
        'dashboard.legal.index' => 'legal',
        'dashboard.legal.create' => 'legal-form',
        'dashboard.legal.edit' => 'legal-form',

        // --- IT ---
        'dashboard.it.index' => 'audit-log',
        'dashboard.it.changelog.index' => 'changelog',
        'dashboard.it.changelog.create' => 'changelog-form',
        'dashboard.it.changelog.edit' => 'changelog-form',
        'dashboard.it.presence.*' => 'monitor-login',
        'dashboard.it.password-resets.*' => 'password-reset',

        // --- Recruitment ---
        'recruitment.openings.index' => 'openings',
        'recruitment.openings.create' => 'opening-form',
        'recruitment.openings.edit' => 'opening-form',
        'recruitment.applications.index' => 'applications',
        'recruitment.applications.show' => 'application-detail',
        'recruitment.applications.convert*' => 'application-convert',

        // --- Export & Import ---
        'dashboard.export-import.index' => 'export-import',
        'dashboard.export-import.preview' => 'export-preview',
        'dashboard.export-import.import.show' => 'import-upload',
        'dashboard.export-import.import.preview' => 'import-preview',
    ],

    'guides' => [

        // =============================================================
        // AREA OWNER
        // =============================================================

        'owner-dashboard' => [
            'title' => 'Dashboard Owner',
            'summary' => 'Ringkasan cepat kondisi tim hari ini. Halaman ini untuk dibaca saja: tiap kartu punya link ke halaman lengkapnya.',
            'access' => 'owner-developer',
            'sections' => [
                'Yang bisa kamu lihat' => [
                    ['Ritme mingguan', 'fokus kerja dan mode (WFO/WFH) tiap hari Senin sampai Jumat.'],
                    ['Kehadiran Hari Ini', 'jumlah karyawan yang sudah absen dibanding total karyawan. Link "Lihat rekap" membuka Rekap Absensi.'],
                    ['Pengajuan Pending', 'total izin/cuti yang menunggu keputusan plus absen yang perlu dicek. Link "Lihat" membuka Persetujuan.'],
                    ['Tugas Berjalan', 'task Work Tracker yang belum berstatus Done atau Postpone. Link "Lihat board" membuka Work Tracker.'],
                    ['Kontrak Akan Habis', 'kontrak karyawan yang berakhir dalam 30 hari ke depan. Link "Lihat" membuka Contract Monitoring.'],
                    ['Birthday & Work Anniversary', 'ulang tahun dan hari jadi kerja yang datang dalam 60 hari ke depan.'],
                    ['Service Length', 'daftar karyawan berdasarkan lama bekerja. Link "People" membuka halaman Karyawan.'],
                ],
                'Perlu diketahui' => [
                    'Kalau di Service Length muncul tulisan "Set join date", isi Tanggal Bergabung di data karyawan yang bersangkutan.',
                    'Tombol "App Saya" di sidebar membawa kamu kembali ke tampilan karyawan (absen, pengajuan, profil).',
                ],
            ],
        ],

        'contact-messages' => [
            'title' => 'Pesan Kontak',
            'summary' => 'Kumpulan pesan yang dikirim pengunjung lewat form Kontak di halaman publik.',
            'access' => 'owner-developer',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Baca pesan', 'pesan terbaru ada di atas, lengkap dengan nama, email, waktu kirim, dan isi pesan.'],
                    ['Tandai Dibaca', 'menghapus badge "Baru" dari pesan itu.'],
                    ['Hapus', 'menghapus pesan secara permanen setelah kamu mengonfirmasi di pop-up. Penghapusan tercatat di Audit Log (nama pengirim dan waktu kirim, tanpa isi pesan).'],
                ],
                'Perlu diketahui' => [
                    'Angka merah di menu "Pesan Kontak" pada sidebar adalah jumlah pesan yang masih berstatus Baru. Angkanya turun setiap kali kamu menandai pesan sebagai dibaca.',
                    'Pesan yang sudah dihapus tidak bisa dikembalikan.',
                    'Halaman ini belum punya fitur balas. Untuk membalas, kirim email langsung ke alamat pengirim.',
                    'Kalau pesan banyak, daftar dibagi per halaman (20 pesan per halaman).',
                ],
            ],
        ],

        'organization' => [
            'title' => 'Struktur Organisasi',
            'summary' => 'Bagan hierarki yang disusun otomatis dari data Atasan Langsung tiap karyawan aktif.',
            'access' => 'owner-developer',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Lihat struktur', 'dari Commissioner sampai level paling bawah; di HP tampil sebagai daftar bertingkat, di desktop sebagai bagan.'],
                    ['Klik nama', 'membuka pop-up berisi akses sistem orang itu: role, modul dashboard (View / Manage), dan cakupan absensinya.'],
                    ['Kelola Karyawan', 'tombol di pojok atas untuk pindah ke daftar karyawan.'],
                ],
                'Perlu diketahui' => [
                    'Halaman ini hanya untuk dilihat. Untuk mengubah bagan, ubah field \'Atasan Langsung\' lewat Karyawan, lalu Edit.',
                    'Karyawan yang dinonaktifkan tidak ikut tampil di bagan.',
                    'Akses di pop-up dibaca langsung dari akun, jadi selalu sama dengan yang dilihat orangnya sendiri. Ubah akses lewat Karyawan > Akses.',
                ],
            ],
        ],

        'employees' => [
            'title' => 'Karyawan',
            'summary' => 'Daftar semua akun internal. Di sini kamu mengelola akun, role, atasan, dan hak akses modul tiap orang.',
            'access' => 'owner-developer',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['+ Tambah Karyawan', 'membuat akun baru.'],
                    ['Cari dan filter', 'cari berdasarkan nama, email, atau divisi. Filter Role untuk menyaring jenis akun.'],
                    ['Tampilkan yang nonaktif', 'centang lalu Terapkan untuk melihat akun yang sudah dinonaktifkan.'],
                    ['Edit', 'ubah data karyawan.'],
                    ['Akses', 'atur modul dashboard apa saja yang boleh dibuka orang itu (hanya untuk Owner, dan tidak tersedia untuk akun Owner).'],
                    ['Nonaktifkan / Aktifkan', 'akun nonaktif tidak bisa login, tetapi riwayat datanya tetap tersimpan. Bisa diaktifkan lagi kapan saja.'],
                ],
                'Perlu diketahui' => [
                    'Role hanyalah label jabatan. Yang menentukan menu apa yang terlihat adalah "Akses" per modul.',
                    'Untuk memasukkan banyak karyawan sekaligus, pakai Export & Import, kartu Manajemen Karyawan.',
                    'Developer bisa mengelola semua akun kecuali akun Owner: akun Owner tidak bisa diedit, dinonaktifkan, atau diaktifkan kembali oleh Developer.',
                    'Karyawan yang lupa password direset lewat menu IT, Reset Password.',
                ],
            ],
        ],

        'employee-form' => [
            'title' => 'Form Karyawan',
            'summary' => 'Isi atau ubah data akun dan data kerja seorang karyawan.',
            'access' => 'owner-developer',
            'sections' => [
                'Arti tiap isian' => [
                    ['Email dan Password', 'dipakai untuk login. Saat mengedit, kosongkan Password Baru kalau tidak ingin mengganti password.'],
                    ['Role', 'label jabatan (Owner, Developer, Manajer, HRD, Karyawan). Hak akses modul diatur terpisah lewat tombol Akses. Developer hanya bisa memilih Karyawan, Manajer, atau HRD; akun Owner dan Developer baru hanya bisa dibuat oleh Owner.'],
                    ['Atasan Langsung', 'menentukan siapa yang menyetujui izin, cuti, lembur, dan koreksi presensi orang ini, sekaligus posisinya di Struktur Organisasi.'],
                    ['Tanggal Bergabung', 'dipakai untuk Work Anniversary dan Service Length.'],
                    ['Tanggal Lahir', 'dipakai untuk pengingat Birthday.'],
                    ['Jatah Cuti Tahunan', 'jumlah hari cuti tahunan per tahun (bawaan 12 hari).'],
                ],
                'Data Payroll (opsional)' => [
                    ['Gaji Pokok', 'kalau dikosongkan, karyawan ini tidak muncul di daftar generate Payroll.'],
                    ['Target Jam Kerja/Hari', 'acuan jam kerja harian karyawan.'],
                    ['Flat Rate Lembur', 'nominal per tanggal lembur yang disetujui, dikalikan jumlah tanggal lembur disetujui bulan itu (bukan dihitung per jam).'],
                ],
                'Perlu diketahui' => [
                    'Minta karyawan baru mengganti password lewat menu Profil setelah login pertama. Password yang diisi di form ini tidak otomatis wajib diganti; kalau seseorang lupa password, pakai menu IT, Reset Password.',
                ],
            ],
        ],

        'employee-access' => [
            'title' => 'Dashboard Access',
            'summary' => 'Atur modul dashboard apa saja yang boleh dibuka seorang karyawan, dan seberapa jauh.',
            'access' => 'owner',
            'sections' => [
                'Tiga level akses' => [
                    ['None', 'modul tidak terlihat dan tidak bisa dibuka.'],
                    ['View', 'hanya bisa melihat data modul.'],
                    ['Manage', 'bisa melihat sekaligus menambah, mengubah, dan menghapus data modul.'],
                ],
                'Perlu diketahui' => [
                    'Klik "Simpan Akses" agar perubahan berlaku. Menu sidebar orang itu langsung menyesuaikan.',
                    'Modul People & Leave adalah pintu masuk ke Rekap Absensi dan Persetujuan Izin/Cuti/Lembur. Meski begitu, siapa yang boleh menyetujui pengajuan tertentu tetap mengikuti atasan langsung. Akses di sini tidak mengubah hal itu.',
                    'Akun Owner selalu punya akses penuh, jadi tidak perlu diatur.',
                    'Setiap perubahan akses tercatat di Audit Log.',
                ],
            ],
        ],

        'team-groups' => [
            'title' => 'Kelompok Tim',
            'summary' => 'Buat kelompok karyawan sendiri (mis. WS TEAM, OPERATING TEAM) untuk membatasi siapa yang melihat sebuah project.',
            'access' => 'owner-developer',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Buat / Edit kelompok', 'isi nama, pilih warna, centang anggotanya. Satu karyawan boleh masuk lebih dari satu kelompok.'],
                    ['Hapus', 'menghapus kelompok. Ditolak kalau masih ada project yang Visibility-nya memakai kelompok itu.'],
                ],
                'Cara memakainya' => [
                    'Setelah dibuat, kelompok muncul sebagai pilihan "Kelompok · nama" di kolom Visibility pada form project (menu Projects).',
                ],
                'Perlu diketahui' => [
                    'Kelompok ini terpisah dari Tim Kerja bawaan di form Karyawan. Keduanya bisa dipakai bersamaan.',
                    'Visibility hanya membatasi kalender bersama di halaman karyawan. Lead project dan PIC task tetap melihat; Owner dan Developer melihat semua.',
                ],
            ],
        ],

        'office-settings' => [
            'title' => 'Pengaturan Kantor',
            'summary' => 'Lokasi kantor, aturan jam kerja, dan warna aksen dashboard. Perubahan langsung berlaku untuk absen berikutnya.',
            'access' => 'owner-developer',
            'sections' => [
                'Lokasi & Radius' => [
                    ['Nama, Alamat, Latitude, Longitude', 'titik kantor untuk pengecekan jarak saat absen. Cara cepat cari koordinat: buka lokasi kantor di Google Maps, klik kanan pada titiknya, koordinat otomatis tersalin.'],
                    ['Radius Toleransi', 'jarak maksimal (meter) dari titik kantor yang dianggap "di dalam radius".'],
                    ['Pengecekan geo', 'kalau dimatikan, absen mode Kantor tidak menghitung jarak sama sekali (diperlakukan seperti WFH).'],
                    ['Tandai di luar radius', 'kalau dimatikan, jarak tetap dicatat sebagai informasi tetapi tidak pernah dianggap masalah.'],
                ],
                'Jam Kerja Normal (WFO)' => [
                    ['Jam Mulai dan Jam Selesai', 'jam selesai juga dipakai untuk menutup otomatis sesi karyawan yang lupa absen pulang (jika tidak punya lembur disetujui).'],
                    ['Toleransi Telat', 'batas menit keterlambatan sebelum status jadi Terlambat.'],
                    ['Minimal Menit Kerja/Hari', 'kurang dari ini masuk status Kurang Jam Kerja dan dihitung per blok 60 menit di rekap bulanan.'],
                    ['Pembagi Hari Kerja Payroll', 'jumlah hari kerja sebulan (bawaan 22) untuk tarif harian: gaji pokok dibagi pembagi ini. Potongan hari absen dan potongan kurang jam di Payroll dihitung dari tarif ini, jadi tidak ada tarif rupiah yang perlu diisi.'],
                ],
                'Warna Aksen' => [
                    'Mengubah warna menu Dashboard/Owner dan menu Work Control di sidebar.',
                ],
                'Beranda Publik' => [
                    ['Judul Besar dan Tagline', 'teks utama di halaman depan website yang dibuka sebelum login.'],
                    ['4 Banner', 'label kecil, judul, dan warna tiap kotak di sisi kanan beranda. Warna teks menyesuaikan otomatis supaya terbaca.'],
                    ['Kembalikan Bawaan', 'mengosongkan semua isian di atas sehingga beranda kembali ke teks awal.'],
                ],
                'Perlu diketahui' => [
                    'Absen tidak pernah diblokir karena radius, baik pengecekan geo dinyalakan maupun dimatikan.',
                    'Penutupan otomatis sesi tidak real-time. Ia terpicu saat ada aktivitas absen atau buka riwayat berikutnya, karena hosting tidak punya cron.',
                    'Kalau Rate Potongan Kurang Jam masih 0, potongan kurang jam di Payroll akan bernilai nol.',
                ],
            ],
        ],

        'module-hub' => [
            'title' => 'Dashboard',
            'summary' => 'Pintu masuk ke semua modul yang boleh kamu buka.',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Klik kartu modul', 'membuka modul itu. Badge di kartu menunjukkan level aksesmu (View atau Manage).'],
                    ['Menu sidebar', 'jalan pintas yang sama, dikelompokkan per bagian (People, Work Control, Finance, dan seterusnya).'],
                ],
                'Perlu diketahui' => [
                    'Modul yang tidak muncul berarti kamu belum diberi akses. Minta Owner mengaturnya lewat menu Karyawan, tombol Akses.',
                ],
            ],
        ],

        // =============================================================
        // WORK CONTROL
        // =============================================================

        'memo-forum' => [
            'title' => 'Memo Forum (MoM & Memo)',
            'summary' => 'Pengumuman internal dan catatan rapat singkat untuk tim, lengkap dengan balasan dari karyawan.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['+ Tambah', 'buat Memo (pengumuman) atau Minutes of Meeting.'],
                    ['Edit', 'ubah isi memo.'],
                    ['Deactivate / Aktifkan', 'memo nonaktif tidak lagi ditampilkan ke karyawan, tetapi tidak dihapus.'],
                    ['Hapus', 'menghapus memo secara permanen.'],
                    ['Balas', 'membalas thread di bawah kartu memo sebagai manajemen.'],
                    ['Tab di atas', 'pindah ke Work Tracker, Timeline Calendar, atau Rapat & Action Item.'],
                ],
                'Arti tampilan kartu' => [
                    ['PINNED', 'memo tampil di kartu "Info dari Owner" pada Home semua karyawan.'],
                    ['Penerima', 'semua karyawan, atau hanya orang yang dipilih.'],
                    ['Read x/y', 'berapa penerima yang sudah membaca dari total penerima.'],
                    ['Hidden n', 'jumlah penerima yang menyembunyikan memo dari Home mereka.'],
                ],
                'Perlu diketahui' => [
                    'Angka merah di menu Memo Forum adalah balasan karyawan yang belum dilihat manajemen. Angkanya hilang otomatis begitu halaman ini dibuka.',
                    'Tombol Tambah, Edit, Hapus, dan Balas hanya muncul untuk akses Manage.',
                ],
            ],
        ],

        'memo-form' => [
            'title' => 'Form Memo / MoM',
            'summary' => 'Buat atau ubah pengumuman dan catatan rapat singkat.',
            'access' => 'work',
            'sections' => [
                'Arti tiap isian' => [
                    ['Jenis', 'Memo (pengumuman) atau Minutes of Meeting.'],
                    ['Tanggal Rapat dan Peserta', 'hanya untuk jenis MoM.'],
                    ['Penerima', 'Semua Karyawan, atau Karyawan Tertentu lalu centang siapa saja penerimanya.'],
                    ['Pin', 'centang agar memo tampil di kartu "Info dari Owner" pada Home semua karyawan.'],
                ],
                'Perlu diketahui' => [
                    'MoM di sini adalah catatan cepat. Untuk MoM lengkap dengan peserta dari tim dan action item per PIC, pakai tab Rapat & Action Item.',
                ],
            ],
        ],

        'work-projects' => [
            'title' => 'Projects',
            'summary' => 'Daftar project master: progress, priority, status, dan jumlah item. Task-nya dikerjakan di Work Tracker.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['+ Add New Project', 'buka jendela (modal) untuk mengisi nama, tanggal mulai/selesai, priority, status, warna, lead, visibility, link tracker, dan progress recap.'],
                    ['Edit', 'ubah data project lewat jendela yang sama.'],
                    ['Open Work Tracker', 'lompat ke Work Tracker yang sudah difilter ke project itu.'],
                    ['Download Excel', 'unduh satu project sebagai file Excel: sheet Project (info project) dan sheet Tracker (semua task per section).'],
                    ['Sinkron Sheet', 'samakan task project dengan tracker di Google Sheet lewat file Excel/CSV. Butuh akses Manage.'],
                    ['Hapus', 'hapus project. Task-nya tidak ikut terhapus.'],
                ],
                'Arti tampilan' => [
                    ['Progress', 'persentase item berstatus Done dari seluruh item project.'],
                    ['Warna project', 'warna yang sama dipakai di Work Tracker dan Timeline Calendar.'],
                    ['Terlihat: ...', 'project ini dibatasi. Hanya tim itu (atau Lead dan PIC task-nya) yang melihatnya di kalender bersama karyawan.'],
                ],
                'Perlu diketahui' => [
                    'Visibility hanya membatasi kalender bersama di halaman karyawan. Halaman dashboard ini tetap menampilkan semua project bagi yang punya akses Work. Tim tiap karyawan diatur di Karyawan → Edit → Tim Kerja.',
                    'Menghapus project tidak menghapus task-nya. Task dipindah menjadi "Tanpa Project".',
                    'Akses View hanya bisa melihat daftar. Menambah, mengubah, dan menghapus butuh Manage.',
                ],
            ],
        ],

        'work-project-sync' => [
            'title' => 'Sinkron Sheet',
            'summary' => 'Samakan task satu project dengan tracker Google Sheet lewat file Excel/CSV. Ada preview dulu; belum ada yang tersimpan sebelum kamu konfirmasi.',
            'access' => 'work',
            'sections' => [
                'Langkah' => [
                    ['Siapkan file', 'di Google Sheet pilih File → Download → Microsoft Excel (.xlsx) atau CSV. Bisa juga memakai hasil Download Excel project yang sudah diedit.'],
                    ['Lihat Preview', 'upload file, lalu cek task baru, task yang berubah, dan baris yang error.'],
                    ['Terapkan Sinkron', 'menyimpan semua perubahan yang tampil di preview. Preview berlaku 30 menit.'],
                ],
                'Aturan' => [
                    ['ID WSM', 'kolom paling kanan di file hasil Download Excel. Baris ber-ID memperbarui task itu; jangan dihapus supaya task tidak dobel.'],
                    ['Tanpa ID', 'dicocokkan lewat section + judul. Kalau tidak ketemu, dibuat sebagai task baru.'],
                    ['PIC', 'dicocokkan ke nama karyawan (maksimal 3). Nama yang tidak dikenal, mis. ALL TEAM, disimpan sebagai teks saja.'],
                ],
                'Perlu diketahui' => [
                    'Sinkron tidak pernah menghapus task. Task di WSM yang tidak ada di file dibiarkan.',
                    'Sel kosong di file tidak mengosongkan data di WSM.',
                    'Ini bukan sambungan langsung ke Google: perubahan di Google Sheet baru masuk ke WSM saat file diunggah di sini.',
                ],
            ],
        ],

        'work-tracker' => [
            'title' => 'Work Tracker',
            'summary' => 'Task per project, dikelompokkan per section dalam bentuk tabel.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Kartu ringkasan di atas', 'klik Hari Ini, Kelewat, Follow Up, atau Done untuk langsung menyaring daftar di bawahnya; angka di kartu sama dengan jumlah task yang tampil. Filter Project dan PIC tetap dipakai, kartu yang sedang aktif diberi garis tebal, dan klik sekali lagi untuk menampilkan semua.'],
                    ['Filter', 'tampilkan satu project, satu PIC, satu progress, atau satu fokus (KELEWAT, HARI INI, BESOK, dst.) saja. Expand All / Collapse All membuka atau menutup semua section.'],
                    ['Kolom cari di atas daftar', 'ketik apa saja (judul task, catatan, nama PIC, section, project, progress); task yang tidak cocok langsung hilang tanpa reload, project dan section yang cocok otomatis terbuka. Beberapa kata = semua kata harus cocok. Tekan / untuk lompat ke kolom ini, Esc untuk mengosongkan.'],
                    ['Kolom cari di pilihan Project dan PIC', 'klik pilihan Project atau PIC (di filter, form Tambah Task, dan kolom PIC di baris), lalu ketik sebagian nama; daftar menyempit langsung. Panah atas/bawah + Enter untuk memilih, Esc untuk menutup.'],
                    ['Progress', 'ubah langsung lewat pilihan di kolom Progress (akses Manage), tersimpan otomatis.'],
                    ['Note', 'ketik di kolom Note, tersimpan otomatis saat kamu klik di luar kolom.'],
                    ['Judul, Date, PIC, Link', 'bisa diubah langsung di barisnya tanpa membuka Edit (akses Manage). Judul tersimpan saat kamu selesai mengetik, Link diubah lewat jendela kecil (kosongkan untuk menghapus), dan ubah Date atau PIC memuat ulang halaman supaya badge fokus ikut berubah.'],
                    ['👁 di judul section', 'atur akses section: "Terbuka untuk semua orang" atau "Hanya orang tertentu". PIC item di section itu otomatis tercentang dan tidak bisa dilepas. Tombol ini hanya muncul untuk Owner dan Developer.'],
                    ['+ di judul section', 'tambah item baru langsung ke section itu.'],
                    ['+ Tambah Task', 'pilih project (harus sudah ada) dan section yang sudah ada di project itu, atau pilih "+ Section baru". Project yang belum punya section langsung diminta membuat section pertamanya. Lalu isi PIC, due date, progress, priority, link, dan notes. Satu task bisa punya sampai 3 PIC (PIC 1, PIC 2, PIC 3), dan semuanya melihat task itu di daftar kerjanya.'],
                    ['Edit / Hapus', 'tombol di ujung kanan tiap baris.'],
                    ['Kelola Projects', 'menuju menu Projects untuk menambah atau mengubah project.'],
                ],
                'Arti tampilan' => [
                    ['Kartu project', 'nama project, jumlah item, dan progress (item Done dibagi seluruh item project).'],
                    ['Section', 'pengelompokan item di dalam project (mis. CONTRACT, SONG). Klik judulnya untuk membuka/menutup.'],
                    ['Badge fokus', 'HARI INI, BESOK, MINGGU INI, KELEWAT, SELESAI, dan sebagainya. Dihitung otomatis dari due date.'],
                ],
                'Perlu diketahui' => [
                    'Semua project dan section tertutup saat halaman dibuka. Menutup project ikut menutup semua section di dalamnya.',
                    'Task wajib masuk project dan section. Kalau belum ada project, tombol + Tambah Task mengarahkan ke menu Projects. Task lama tanpa project tampil di kartu "Tanpa Project" — buka Edit dan pilih project supaya rapi.',
                    'Task tanpa project muncul di kartu "Tanpa Project" paling bawah.',
                    'Section dengan label 🔒 hanya bisa dibuka oleh orang yang dipilih, Owner/Developer, dan PIC (utama atau tambahan) dari item di dalamnya. Orang lain, termasuk yang punya akses Manage, melihat section itu terkunci dengan tulisan "Tidak ada akses ke item di dalam section ini"; isinya tidak tampil di tracker, kalender, maupun file Excel, dan tidak bisa diubah. Yang boleh mengatur akses ini hanya Owner dan Developer.',
                    'Akses View hanya bisa melihat tabel. Mengubah progress/note/judul/tanggal/PIC/link, menambah, dan menghapus butuh Manage.',
                    'Untuk memasukkan banyak task dari Excel, pakai Export & Import, kartu Work Tracker.',
                ],
            ],
        ],

        'timeline-calendar' => [
            'title' => 'Timeline Calendar',
            'summary' => 'Kalender bersama berisi deadline Work Tracker seluruh tim. Bukan kalender pribadi.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Panah dan Today', 'pindah bulan sebelumnya, bulan berikutnya, atau kembali ke bulan ini.'],
                    ['Filter Project dan PIC', 'tampilkan deadline project atau orang tertentu saja.'],
                ],
                'Arti tampilan' => [
                    ['Kotak berwarna di tanggal', 'satu task dengan deadline hari itu, warnanya mengikuti project. Arahkan kursor untuk melihat judul dan PIC lengkap.'],
                    ['+N', 'ada task lain di tanggal itu. Tiap tanggal hanya menampilkan 3 task, klik +N untuk membuka popup harian berisi semuanya.'],
                    ['Deretan hari di atas kalender', 'ritme kerja (fokus, WFO/WFH/Event, jam) untuk tiap hari. Sabtu dan Minggu berisi ritme event.'],
                    ['Titik warna (HP dan tablet)', 'jumlah task di tanggal itu. Ketuk tanggalnya untuk membuka popup harian.'],
                ],
                'Perlu diketahui' => [
                    'Klik tanggal (atau +N) membuka popup harian: ritme hari itu dan semua task di tanggal tersebut.',
                    'Di desktop, akses Manage bisa menyeret task ke tanggal lain untuk memindahkan deadline-nya. Di HP dan tablet kalender hanya untuk dilihat; ubah task di Work Tracker.',
                    'Ritme tiap hari (termasuk Sabtu/Minggu) diubah oleh pemilik akses Manage lewat panel pengaturan ritme di atas kalender.',
                ],
            ],
        ],

        'meetings' => [
            'title' => 'Rapat & Action Item',
            'summary' => 'Catatan rapat terstruktur: peserta dari tim, keputusan, dan action item per PIC yang bisa masuk ke Work Tracker.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['+ Tambah MoM', 'buat catatan rapat baru (akses Manage).'],
                    ['Detail', 'lihat catatan lengkap, action item, dan kirim ringkasannya ke tim.'],
                    ['Edit dan Hapus', 'ubah atau hapus catatan rapat. Hapus bersifat permanen.'],
                ],
                'Arti tampilan kartu' => [
                    ['Sudah di-blast', 'ringkasan rapat ini sudah pernah dikirim ke karyawan sebagai memo.'],
                    ['Jumlah action item dan peserta tim', 'ringkasan isi catatan tanpa harus membuka detail.'],
                ],
            ],
        ],

        'meeting-form' => [
            'title' => 'Form MoM',
            'summary' => 'Isi catatan rapat lengkap dengan peserta dan action item.',
            'access' => 'work',
            'sections' => [
                'Arti tiap isian' => [
                    ['Tanggal, Jam, Project, Agenda', 'Jam dan Project boleh dikosongkan.'],
                    ['Peserta (dari tim)', 'centang karyawan yang hadir.'],
                    ['Peserta Tambahan', 'tulis nama tamu atau klien yang bukan karyawan.'],
                    ['Catatan dan Keputusan', 'isi pembahasan dan hasil rapat.'],
                    ['Action Items', 'satu baris per tugas: isi tugas, pilih PIC (atau ALL TEAM), dan due date. Tombol "Tambah Baris" menambah baris baru.'],
                    ['Masukkan action items ke Work Tracker otomatis', 'kalau dicentang, action item ikut menjadi task di Work Tracker.'],
                ],
            ],
        ],

        'meeting-detail' => [
            'title' => 'Detail MoM',
            'summary' => 'Catatan rapat lengkap: peserta, catatan, keputusan, dan action item.',
            'access' => 'work',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Edit', 'ubah catatan rapat (akses Manage).'],
                    ['Blast Summary', 'mengirim ringkasan rapat sebagai Memo ke semua karyawan.'],
                    ['Blast Ulang', 'muncul setelah pernah di-blast. Tiap blast membuat memo baru, bukan memperbarui memo lama.'],
                ],
                'Perlu diketahui' => [
                    'Di daftar Action Items terlihat PIC, due date, dan status task-nya di Work Tracker (jika action item dimasukkan ke sana).',
                    'PDF notulen rapat bisa diunduh lewat Export & Import, kartu Meetings / MoM.',
                ],
            ],
        ],

        // =============================================================
        // HR ADMIN
        // =============================================================

        'attendance-recap' => [
            'title' => 'Rekap Absensi',
            'summary' => 'Ringkasan kehadiran karyawan pada satu tanggal, dengan jalan ke riwayat bulanan tiap orang.',
            'access' => 'people',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Pilih tanggal', 'lihat kehadiran hari lain. Tombol "Hari Ini" mengembalikan ke hari ini.'],
                    ['Riwayat', 'buka riwayat absensi bulanan karyawan itu.'],
                ],
                'Arti tampilan' => [
                    ['Kartu ringkasan', 'Total, Hadir, Terlambat, Izin/Cuti, dan Belum Absen pada tanggal yang dipilih.'],
                    ['Kolom Radius', 'hanya untuk absen mode Kantor: Dalam radius atau Di luar radius. Tidak berarti absen ditolak, hanya penanda.'],
                    ['Status', 'Hadir, Terlambat, Sedang Bekerja, Kurang Jam Kerja, Lupa Absen Pulang, atau Belum Absen.'],
                ],
                'Perlu diketahui' => [
                    'Owner dan HRD melihat semua karyawan. Akun lain melihat dirinya sendiri dan seluruh bawahannya.',
                    'Karyawan yang sedang izin/cuti disetujui tidak dihitung sebagai Belum Absen.',
                    'Rekap bisa diunduh sebagai Excel atau PDF lewat Export & Import.',
                ],
            ],
        ],

        'attendance-detail' => [
            'title' => 'Riwayat Absensi Karyawan',
            'summary' => 'Absensi satu karyawan sepanjang satu bulan, hari demi hari.',
            'access' => 'people',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Bulan Lalu dan Bulan Depan', 'pindah bulan.'],
                    ['Lihat lokasi', 'membuka titik lokasi absen masuk atau pulang di Google Maps, lengkap dengan jaraknya dari kantor.'],
                    ['Lihat selfie', 'thumbnail foto absen masuk dan pulang (kalau ada).'],
                    ['Koreksi jam absen', 'ubah jam masuk dan/atau pulang. Alasan koreksi wajib diisi dan bisa dilihat karyawan. Tombolnya hanya tampil untuk akses Manage pada modul People.'],
                    ['Tandai Absen', 'menandai satu tanggal sebagai tidak masuk tanpa keterangan (keterangan wajib). Hanya hari yang ditandai ini yang dipotong Payroll. Tidak bisa untuk tanggal masa depan, tanggal yang ada catatan masuknya, atau tanggal yang tercakup izin/cuti/sakit disetujui. Bisa dibatalkan selama payroll bulan itu belum difinalisasi.'],
                ],
                'Perlu diketahui' => [
                    'Setelah dikoreksi, kartu menampilkan siapa yang mengoreksi, kapan, dan alasannya.',
                    'Kalau tombol koreksi tidak muncul, aksesmu di modul People masih View. Karyawan sendiri bisa mengajukan koreksi lewat aplikasinya, lalu diputuskan di halaman Persetujuan Koreksi Presensi.',
                    'Panel "Izin/Cuti Bulan Ini" muncul di atas kalau karyawan punya pengajuan di bulan itu.',
                ],
            ],
        ],

        'approval-leave' => [
            'title' => 'Persetujuan Izin/Cuti',
            'summary' => 'Pengajuan izin dan cuti yang menunggu keputusan, beserta riwayat keputusannya.',
            'access' => 'people',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Tab status', 'Pending, Disetujui, Ditolak, Dibatalkan, atau Semua.'],
                    ['Setujui', 'menyetujui pengajuan.'],
                    ['Tolak', 'menolak pengajuan. Alasan penolakan wajib diisi.'],
                    ['Batalkan izin/cuti ini', 'membatalkan pengajuan yang masih pending atau sudah disetujui, selama tanggal selesainya belum lewat. Alasan wajib diisi.'],
                    ['Link di atas', 'pindah ke Persetujuan Lembur atau Persetujuan Koreksi Presensi.'],
                ],
                'Perlu diketahui' => [
                    'Owner melihat dan bisa memutuskan semua pengajuan. Akun lain hanya melihat dan memutuskan pengajuan bawahan langsungnya.',
                    'Akses modul People hanya membuka halaman ini. Yang berwenang memutuskan tetap atasan langsung.',
                    'Hanya cuti tahunan yang disetujui yang mengurangi jatah cuti karyawan.',
                    'Setiap keputusan tercatat di Audit Log.',
                ],
            ],
        ],

        'approval-overtime' => [
            'title' => 'Persetujuan Lembur',
            'summary' => 'Pengajuan lembur yang menunggu keputusan, beserta riwayat keputusannya.',
            'access' => 'people',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Tab status', 'Pending, Disetujui, Ditolak, Dibatalkan, atau Semua.'],
                    ['Setujui', 'menyetujui pengajuan lembur.'],
                    ['Tolak', 'menolak pengajuan. Alasan penolakan wajib diisi.'],
                    ['Batalkan lembur ini', 'membatalkan lembur yang pending atau sudah disetujui, selama tanggalnya belum lewat. Alasan wajib diisi.'],
                ],
                'Perlu diketahui' => [
                    'Owner memutuskan semua pengajuan. Akun lain hanya bawahan langsungnya.',
                    'Lembur yang disetujui dihitung Payroll dengan Flat Rate Lembur karyawan, per pengajuan disetujui.',
                    'Lembur yang disetujui juga mencegah sesi kerja ditutup otomatis di jam selesai normal.',
                ],
            ],
        ],

        'approval-correction' => [
            'title' => 'Persetujuan Koreksi Presensi',
            'summary' => 'Pengajuan karyawan untuk memperbaiki jam absen masuk atau pulangnya.',
            'access' => 'people',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Tab status', 'Pending, Disetujui, Ditolak, Dibatalkan, atau Semua.'],
                    ['Setujui', 'jam yang diminta karyawan langsung diterapkan ke data presensi.'],
                    ['Tolak', 'menolak pengajuan, alasan wajib diisi.'],
                ],
                'Perlu diketahui' => [
                    'Pengajuan yang disetujui ditandai "sudah diterapkan ke presensi".',
                    'Owner memutuskan semua pengajuan. Akun lain hanya bawahan langsungnya.',
                ],
            ],
        ],

        'kpi' => [
            'title' => 'KPI & Performance',
            'summary' => 'Target kinerja seluruh tim. Data yang sama tampil di kartu "My KPI" masing-masing karyawan.',
            'access' => 'kpi',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter Karyawan', 'tampilkan KPI satu orang saja.'],
                    ['+ Tambah KPI', 'buat target baru untuk seorang karyawan (akses Manage).'],
                    ['Edit dan Hapus', 'ubah progress atau hapus KPI. Hapus bersifat permanen.'],
                ],
                'Arti tampilan kartu' => [
                    ['Persen pencapaian', 'Progress Saat Ini dibagi Target. Hijau kalau 90% ke atas, kuning 60% sampai kurang dari 90%, merah di bawah 60%.'],
                    ['Weight dan Due', 'bobot KPI dan tenggat waktunya (jika diisi).'],
                ],
                'Perlu diketahui' => [
                    'Rekap KPI bisa diunduh sebagai Excel, dan KPI bisa diimpor massal, lewat Export & Import.',
                ],
            ],
        ],

        'kpi-form' => [
            'title' => 'Form KPI',
            'summary' => 'Tetapkan target kinerja untuk seorang karyawan dan perbarui progress-nya.',
            'access' => 'kpi',
            'sections' => [
                'Arti tiap isian' => [
                    ['Periode', 'label bebas, mis. Q3 2026.'],
                    ['Target dan Progress Saat Ini', 'angka target dan capaian sejauh ini. Persen pencapaian dihitung dari keduanya.'],
                    ['Unit', 'satuan angka, mis. %, pcs, Rp (opsional).'],
                    ['Weight %', 'bobot KPI ini dibanding KPI lain (opsional).'],
                    ['Status', 'Active, Completed, atau Archived.'],
                    ['Catatan Owner', 'catatan tambahan (opsional).'],
                ],
            ],
        ],

        'contracts' => [
            'title' => 'Contract Monitoring',
            'summary' => 'Arsip kontrak kerja karyawan: file, masa berlaku, dan catatan.',
            'access' => 'contracts',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter Karyawan', 'tampilkan kontrak satu orang saja.'],
                    ['Buka file', 'klik nama file di kartu kontrak untuk membukanya di tab baru. File bersifat privat dan hanya bisa dibuka setelah login dengan akses yang sesuai.'],
                    ['+ Upload Kontrak', 'unggah kontrak baru (akses Manage).'],
                    ['Edit dan Hapus', 'ubah data atau hapus kontrak. Hapus bersifat permanen.'],
                ],
                'Perlu diketahui' => [
                    'Badge "Segera Berakhir" muncul untuk kontrak yang berakhir dalam 30 hari. Jumlahnya juga tampil di Dashboard Owner.',
                    'Badge itu hanya bisa muncul kalau Tanggal Selesai diisi.',
                ],
            ],
        ],

        'contract-form' => [
            'title' => 'Form Kontrak',
            'summary' => 'Unggah atau perbarui kontrak kerja seorang karyawan.',
            'access' => 'contracts',
            'sections' => [
                'Arti tiap isian' => [
                    ['File Kontrak', 'PDF, Word, atau gambar, maksimal 10 MB. Saat mengedit, biarkan kosong kalau file tidak diganti.'],
                    ['Tanggal Mulai dan Selesai', 'opsional, tetapi Tanggal Selesai dibutuhkan agar peringatan "Segera Berakhir" bekerja.'],
                    ['Catatan', 'keterangan tambahan (opsional).'],
                ],
            ],
        ],

        'payroll' => [
            'title' => 'Payroll Overview',
            'summary' => 'Take home pay karyawan per bulan. Hasilnya disimpan sebagai riwayat, tidak dihitung ulang otomatis.',
            'access' => 'payroll',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Pilih Periode', 'lihat payroll bulan lain.'],
                    ['Generate Payroll', 'hitung payroll untuk periode terpilih. Kosongkan pilihan karyawan untuk memproses semua karyawan yang punya gaji pokok (akses Manage).'],
                    ['Detail', 'buka rincian payroll satu karyawan.'],
                ],
                'Arti tampilan' => [
                    ['Total Payroll', 'jumlah seluruh payroll yang sudah digenerate periode ini.'],
                    ['Belum Digenerate', 'karyawan bergaji yang belum punya payroll periode ini.'],
                    ['Belum Ada Gaji Pokok', 'karyawan tanpa gaji pokok. Lengkapi di data karyawan agar bisa digenerate.'],
                    ['Status', 'draft, finalized, atau paid.'],
                ],
                'Perlu diketahui' => [
                    'Generate ulang hanya menyentuh payroll berstatus draft. Yang sudah final atau dibayar dilewati dan tidak ditimpa.',
                    'Potongan dihitung dari gaji: hari yang ditandai Absen dan kekurangan jam kerja. Hari tanpa masuk yang tidak ditandai Absen tidak dipotong.',
                    'Slip gaji PDF bisa diunduh lewat Export & Import, kartu Payroll.',
                ],
            ],
        ],

        'payroll-detail' => [
            'title' => 'Detail Payroll',
            'summary' => 'Rincian take home pay satu karyawan untuk satu periode, beserta tahapan statusnya.',
            'access' => 'payroll',
            'sections' => [
                'Rincian perhitungan' => [
                    ['Gaji Pokok', 'dari data karyawan.'],
                    ['Lembur', 'jumlah lembur disetujui dikali flat rate lembur karyawan.'],
                    ['Potongan Kurang Jam', 'jumlah blok kurang jam kerja dikali tarif per blok (gaji dibagi pembagi hari, dibagi jam kerja per hari). Sisa menit yang belum genap satu blok tidak dipotong bulan itu.'],
                    ['Potongan Hari Absen', 'jumlah hari yang ditandai Absen dikali tarif harian (gaji dibagi pembagi hari). Penanda dibuat di Riwayat Absensi karyawan.'],
                    ['Penyesuaian Lain', 'angka manual, boleh minus.'],
                    ['Total', 'hasil semua komponen di atas, dan tidak pernah di bawah Rp 0.'],
                ],
                'Yang bisa dilakukan (akses Manage)' => [
                    ['Simpan Penyesuaian', 'isi Penyesuaian Lain dan catatan. Hanya bisa saat masih draft.'],
                    ['Finalisasi', 'mengunci payroll. Setelah itu tidak bisa digenerate ulang atau diedit.'],
                    ['Tandai Sudah Dibayar', 'muncul setelah difinalisasi. Setelah ditandai, riwayatnya permanen tanpa aksi lanjutan.'],
                    ['Hapus Draft', 'menghapus payroll yang masih draft.'],
                    ['Buka Kembali Jadi Draft', 'khusus Owner, hanya untuk payroll berstatus Final. Alasan wajib diisi dan tercatat di Audit Log. Payroll yang sudah Dibayar tidak bisa dibuka; koreksinya lewat Penyesuaian Lain di bulan berikutnya.'],
                ],
                'Perlu diketahui' => [
                    'Alur status: draft, lalu finalized, lalu paid. Payroll Final bisa dibuka kembali jadi draft oleh Owner.',
                    'Generate, penyesuaian, finalisasi, pembayaran, dan hapus draft semuanya tercatat di Audit Log.',
                ],
            ],
        ],

        // =============================================================
        // FINANCE, ROYALTY, LEGAL
        // =============================================================

        'budget' => [
            'title' => 'Project Budgeting',
            'summary' => 'Budget vs realisasi (actual) per project, disusun Project > Kategori > Item seperti Work Tracker, lengkap dengan grafik dan laporan PDF.',
            'access' => 'budget',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter', 'saring berdasarkan Project, Kategori, Lagu, atau Status (Melebihi budget, Dalam budget, Belum ada realisasi). Ringkasan, grafik, dan PDF ikut mengikuti filter.'],
                    ['Expand All dan Collapse All', 'buka atau tutup semua project dan kategori sekaligus.'],
                    ['Edit satuan', 'ubah nama item, lagu, Budget, Actual, link bukti, dan catatan langsung di tabel tanpa membuka form (akses Manage). Perubahan tersimpan saat kolom ditinggalkan.'],
                    ['Kategori', 'tambah kategori baru, ubah warna, geser urutan dengan panah, atau hapus kategori yang sudah kosong (akses Manage).'],
                    ['Ikon mata di header kategori', 'atur siapa saja yang boleh melihat kategori itu. Kategori yang dibatasi hilang dari halaman, grafik, PDF, dan Excel orang lain.'],
                    ['Isi/Edit Project Budget', 'isi atau ubah dana keseluruhan untuk semua project (akses Manage). Bisa diisi walau belum ada project.'],
                    ['Grafik Budget vs Actual', 'pilih Per Kategori, Per Project, atau Per Lagu untuk mengubah cara batang dikelompokkan.'],
                    ['Unduh PDF', 'laporan siap cetak (A4 mendatar) sesuai filter dan pengelompokan grafik yang sedang dibuka.'],
                    ['Export Excel dan Import Excel', 'unduh data budget, atau masukkan banyak baris sekaligus lewat template (Import butuh akses Manage).'],
                    ['+ Tambah Budget dan Edit', 'tambah atau ubah satu item lewat halaman form sendiri (akses Manage). Hapus bersifat permanen.'],
                ],
                'Arti angka' => [
                    ['Project Budget', 'dana keseluruhan untuk semua project, diisi manual. Tanda "–" atau "Belum diisi" berarti belum ada angkanya.'],
                    ['Budget Allocation', 'jumlah Budget semua item (dulu berlabel Total Budget). Ini yang sudah dibagi-bagi ke item. Mengikuti filter.'],
                    ['Unallocated / Over-allocated', 'Project Budget dikurangi jumlah Budget SEMUA item (tidak terpengaruh filter). Tampil di bawah angka Project Budget. Merah berarti alokasi item sudah melebihi dana.'],
                    ['Actual', 'biaya yang sudah benar-benar keluar.'],
                    ['Remaining dan Variance', 'Budget Allocation dikurangi Actual. Positif berarti masih ada sisa anggaran, negatif berarti melebihi anggaran dan ditandai "Melebihi budget".'],
                    ['Utilization', 'persen Actual terhadap Budget Allocation. Tanda "–" berarti belum ada budget yang bisa dibandingkan.'],
                    ['Batang grafik', 'batang biru muda = Budget, batang biru tua = Actual. Batang Actual berubah merah kalau melebihi Budget.'],
                ],
                'Perlu diketahui' => [
                    'Project Budget hanya satu angka untuk seluruh project dan hanya diubah lewat tombol Isi/Edit Project Budget; angkanya tidak berubah otomatis saat item ditambah atau diubah.',
                    'Kategori dikelompokkan tanpa membedakan huruf besar/kecil, jadi "Marketing" dan "marketing" dianggap satu kategori.',
                    'Kategori hanya bisa dihapus kalau sudah kosong. Hapus atau pindahkan item-nya dulu.',
                    'Jika ada kategori yang dibatasi, Unallocated tidak ditampilkan bagi orang yang tidak melihat semua kategori, supaya total kategori tersembunyi tidak bocor lewat selisih.',
                    'Lagu adalah teks bebas (belum terhubung ke data Royalty). Tulis judul dengan ejaan yang sama agar terkelompok jadi satu di grafik Per Lagu.',
                    'Link Bukti Bayar sebaiknya link Google Drive ke bukti pembayaran. Hanya link http/https yang diterima.',
                ],
            ],
        ],

        'budget-form' => [
            'title' => 'Form Budget',
            'summary' => 'Tambah atau ubah satu baris budget project.',
            'access' => 'budget',
            'sections' => [
                'Arti tiap isian' => [
                    ['Project', 'project yang memiliki biaya ini.'],
                    ['Kategori', 'pilih kategori yang sudah ada di project itu, atau pilih "+ Kategori baru" untuk membuat yang baru. Kategori yang dibatasi dan tidak bisa kamu lihat tidak muncul dan tidak bisa dipakai.'],
                    ['Item', 'nama biaya, mis. Iklan, Studio, Hosting.'],
                    ['Budget (Rp)', 'anggaran yang direncanakan.'],
                    ['Actual (Rp)', 'realisasi biaya. Boleh 0 kalau belum ada pengeluaran.'],
                    ['Lagu', 'judul lagu yang terkait dengan biaya ini (opsional). Dipakai untuk grafik Per Lagu.'],
                    ['Link Bukti Bayar', 'link ke bukti pembayaran, mis. Google Drive (opsional).'],
                    ['Catatan', 'keterangan tambahan (opsional).'],
                ],
            ],
        ],

        'budget-fund' => [
            'title' => 'Project Budget',
            'summary' => 'Dana keseluruhan untuk semua project. Hanya bisa diubah di sini; tidak ada tambah atau hapus.',
            'access' => 'budget',
            'sections' => [
                'Arti tiap isian' => [
                    ['Project Budget (Rp)', 'total dana yang tersedia untuk seluruh project, supaya semua budget item punya dana dari awal. Boleh diisi walau belum ada project.'],
                    ['Budget Allocation saat ini', 'jumlah Budget semua item di semua project. Hanya info pembanding, tidak bisa diubah di sini.'],
                ],
                'Perlu diketahui' => [
                    'Angka Project Budget tidak berubah otomatis saat item ditambah atau diubah.',
                    'Setiap perubahan Project Budget tercatat di Audit Log.',
                ],
            ],
        ],

        'budget-access' => [
            'title' => 'Akses Kategori Budget',
            'summary' => 'Atur siapa saja yang boleh melihat satu kategori budget.',
            'access' => 'budget',
            'sections' => [
                'Cara kerja' => [
                    ['Tidak ada yang dicentang', 'kategori terbuka untuk semua orang yang punya akses modul Project Budgeting.'],
                    ['Ada yang dicentang', 'hanya orang itu yang melihat kategori ini, ditambah Owner dan Developer yang selalu bisa melihat semuanya.'],
                ],
                'Perlu diketahui' => [
                    'Kategori yang dibatasi hilang dari halaman, grafik, PDF, dan Excel orang yang tidak dicentang.',
                    'Daftar hanya berisi orang yang punya akses modul Project Budgeting. Berikan akses modulnya dulu lewat Dashboard Access.',
                    'Setiap perubahan akses tercatat di Audit Log.',
                ],
            ],
        ],

        'royalty' => [
            'title' => 'Royalty Dashboard',
            'summary' => 'Daftar entri royalti beserta bagian (share), recoup, dan status pembayarannya.',
            'access' => 'royalty',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter status', 'Estimated, Reported, Ready to Pay, atau Paid.'],
                    ['+ Tambah Entry', 'catat entri royalti baru (akses Manage).'],
                    ['Edit dan Hapus', 'ubah angka atau status, atau hapus entri. Hapus bersifat permanen.'],
                ],
                'Arti angka' => [
                    ['Gross', 'pendapatan kotor.'],
                    ['Share', 'persentase bagian kita dari Gross.'],
                    ['Recoup', 'jumlah yang dipotong untuk menutup biaya di muka.'],
                    ['Net Payable', 'Gross dikali Share, dikurangi Recoup. Itu yang benar-benar dibayarkan.'],
                ],
            ],
        ],

        'royalty-form' => [
            'title' => 'Form Royalty Entry',
            'summary' => 'Catat atau ubah satu entri royalti.',
            'access' => 'royalty',
            'sections' => [
                'Arti tiap isian' => [
                    ['Judul', 'nama entri, mis. judul lagu atau album.'],
                    ['Periode dan Sumber', 'opsional, mis. periode laporan dan sumbernya (Spotify, YouTube, label).'],
                    ['Status', 'Estimated, Reported, Ready to Pay, atau Paid.'],
                    ['Gross, Share, Recoup', 'dasar hitung Net Payable: Gross x Share% dikurangi Recoup.'],
                    ['Catatan', 'keterangan tambahan (opsional).'],
                ],
            ],
        ],

        'legal' => [
            'title' => 'Legal',
            'summary' => 'Arsip dokumen legal: kontrak album/lagu dan perjanjian royalti, lengkap dengan masa berlaku.',
            'access' => 'legal',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter kategori', 'Album Contracts atau Royalty Agreements. Dua menu di bagian LEGAL pada sidebar membuka halaman ini dengan kategori yang sudah terpilih.'],
                    ['Buka file', 'klik nama file di kartu dokumen untuk membukanya di tab baru. File bersifat privat dan hanya bisa dibuka setelah login dengan akses yang sesuai.'],
                    ['+ Upload Dokumen', 'unggah dokumen baru (akses Manage).'],
                    ['Edit dan Hapus', 'ubah data atau hapus dokumen. Hapus bersifat permanen.'],
                ],
                'Perlu diketahui' => [
                    'Badge "Segera Berakhir" muncul untuk dokumen yang berakhir dalam 30 hari, asalkan Tanggal Selesai diisi.',
                ],
            ],
        ],

        'legal-form' => [
            'title' => 'Form Dokumen Legal',
            'summary' => 'Unggah atau perbarui dokumen legal.',
            'access' => 'legal',
            'sections' => [
                'Arti tiap isian' => [
                    ['Kategori', 'Album Contracts atau Royalty Agreements.'],
                    ['Judul dan Pihak Terkait', 'nama dokumen dan pihak lawan (label, artist, publisher). Pihak terkait opsional.'],
                    ['File Dokumen', 'PDF, Word, atau gambar, maksimal 10 MB. Saat mengedit, biarkan kosong kalau file tidak diganti.'],
                    ['Tanggal Mulai dan Selesai', 'opsional, tetapi Tanggal Selesai dibutuhkan untuk badge "Segera Berakhir".'],
                    ['Catatan', 'keterangan tambahan (opsional).'],
                ],
            ],
        ],

        // =============================================================
        // IT
        // =============================================================

        'monitor-login' => [
            'title' => 'Monitor Login',
            'summary' => 'Melihat siapa yang sedang online, sedang membuka halaman apa, dan kapan terakhir online. Hanya untuk dibaca.',
            'access' => 'it',
            'sections' => [
                'Arti status' => [
                    ['Online', 'karyawan aktif memakai aplikasi dalam 3 menit terakhir.'],
                    ['Idle', 'tab masih terbuka tapi tidak ada aktivitas selama 3 sampai 15 menit.'],
                    ['Offline', 'tidak ada aktivitas lebih dari 15 menit, sudah logout, atau belum pernah tercatat.'],
                ],
                'Yang bisa dilakukan' => [
                    ['Kartu ringkasan', 'klik Online, Idle, atau Offline untuk memfilter daftar.'],
                    ['Cari', 'cari berdasarkan nama, jabatan, atau divisi.'],
                    'Daftar memperbarui dirinya sendiri tiap 15 detik selama tab ini terlihat.',
                ],
                'Perlu diketahui' => [
                    'Yang tercatat hanya nama halaman (misalnya Work Tracker), bukan alamat lengkap atau isi pekerjaan karyawan.',
                    'Karyawan yang belum membuka aplikasi sejak fitur ini aktif akan tampil "Belum ada data aktivitas".',
                    'Waktu aktivitas hanya bertambah kalau karyawan benar-benar berinteraksi (klik, ketik, scroll), bukan sekadar membiarkan tab terbuka.',
                ],
            ],
        ],

        'audit-log' => [
            'title' => 'Audit Log',
            'summary' => 'Jejak aktivitas sistem: siapa melakukan apa dan kapan. Hanya untuk dibaca.',
            'access' => 'it',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Cari dan filter', 'cari berdasarkan aksi, detail, nama pelaku, atau alamat IP. Persempit lewat pilihan pelaku, area (nama halaman), dan rentang tanggal, lalu klik Filter. Tombol Reset menghapus semua filter.'],
                    ['Tab System Changelog', 'pindah ke catatan rilis fitur.'],
                    ['Tab Reset Password', 'reset password karyawan (hanya muncul untuk akses Manage).'],
                ],
                'Yang tercatat' => [
                    'Semua perubahan data: tambah, ubah, dan hapus di Work Tracker (termasuk edit cepat progress, catatan, judul, dan PIC), Project Budgeting, KPI, kontrak, legal, royalty, MoM, memo, changelog, dan rekrutmen. Untuk perubahan, tertulis nilai lama dan barunya, misalnya Progress: Pending → Done.',
                    'Karyawan, Dashboard Access, Pengaturan Kantor, reset dan ganti password, serta import data.',
                    'Keputusan atasan atas izin/cuti, lembur, dan koreksi presensi (setujui, tolak, batalkan), koreksi manual absensi, dan sesi absen yang ditutup otomatis oleh sistem. Koreksi presensi dan koreksi manual menulis jam dan menitnya.',
                    'Payroll: generate, penyesuaian, finalisasi, tandai dibayar, dan hapus draft.',
                    'Percobaan login yang gagal (password salah atau email tidak terdaftar). Login yang berhasil tidak dicatat di sini; lihat Monitor Login untuk login terakhir.',
                ],
                'Perlu diketahui' => [
                    'Yang tidak dicatat: absen masuk/pulang (sudah ada di catatan absensi), membaca memo, foto profil dan warna tema, serta kunci dashboard.',
                    'Aksi yang belum punya catatan rinci tetap muncul sebagai "Perubahan data (tidak terinci)", jadi tidak ada perubahan yang hilang dari jejak.',
                    'Isi password, file, dan isi memo tidak pernah ditulis di log. Alamat IP hanya disimpan untuk kejadian keamanan (login gagal, password, akses dashboard). Isi catatan task tidak ditulis. Pengajuan karyawan sendiri tidak diulang di sini karena sudah ada di Riwayat Pengajuan. Log lebih dari 12 bulan dihapus otomatis.',
                    'Log ditampilkan 25 per halaman, yang terbaru di atas. Rekapnya (termasuk area dan IP) bisa diunduh sebagai Excel lewat Export & Import.',
                ],
            ],
        ],

        'changelog' => [
            'title' => 'System Changelog',
            'summary' => 'Catatan rilis fitur sistem untuk Owner dan tim.',
            'access' => 'it',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter status', 'Planned (direncanakan) atau Released (sudah dirilis).'],
                    ['+ Tambah Changelog', 'catat rilis baru (akses Manage).'],
                    ['Edit dan Hapus', 'ubah atau hapus catatan. Hapus bersifat permanen.'],
                ],
                'Perlu diketahui' => [
                    'Tab Audit Log di atas membawa kamu kembali ke jejak aktivitas sistem.',
                ],
            ],
        ],

        'changelog-form' => [
            'title' => 'Form Changelog',
            'summary' => 'Catat atau ubah satu rilis fitur.',
            'access' => 'it',
            'sections' => [
                'Arti tiap isian' => [
                    ['Versi', 'nomor versi, mis. v1.4.0.'],
                    ['Tanggal Rilis dan Status', 'Planned kalau masih rencana, Released kalau sudah rilis.'],
                    ['Judul', 'nama rilis, mis. Modul Legal & Payroll.'],
                    ['Modul Terkait', 'nama modul dipisah koma (opsional).'],
                    ['Daftar Perubahan', 'satu baris sama dengan satu poin perubahan.'],
                ],
            ],
        ],

        'password-reset' => [
            'title' => 'Reset Password',
            'summary' => 'Buat password sementara untuk karyawan yang lupa password. Belum ada reset mandiri lewat email, jadi reset dilakukan oleh tim IT.',
            'access' => 'it',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Cari', 'cari akun berdasarkan nama, email, atau divisi.'],
                    ['Reset', 'membuat password sementara acak untuk akun itu. Password tampil di kartu hijau di atas daftar.'],
                ],
                'Setelah di-reset' => [
                    'Password sementara hanya tampil satu kali. Kalau halaman dimuat ulang, password hilang dan tidak disimpan di mana pun. Kalau terlanjur hilang, reset lagi.',
                    'Sampaikan password ke pemilik akun lewat jalur yang aman.',
                    'Semua sesi login lama akun itu langsung dikeluarkan.',
                    'Saat login berikutnya, pemilik akun wajib mengganti password sebelum bisa memakai halaman lain.',
                    'Setiap reset tercatat di Audit Log (tanpa password-nya).',
                ],
                'Perlu diketahui' => [
                    'Akun sendiri tidak bisa direset di sini; ganti lewat halaman Profil.',
                    'Akun Owner bisa direset oleh Owner lain atau Developer (kalau Owner lupa password, minta Developer mereset). Akun Developer hanya bisa direset oleh Owner atau Developer lain. Pemegang akses IT biasa tidak bisa mereset akun Owner maupun Developer.',
                    'Halaman ini hanya bisa dibuka dengan akses Manage pada modul IT.',
                ],
            ],
        ],

        // =============================================================
        // RECRUITMENT
        // =============================================================

        'openings' => [
            'title' => 'Lowongan',
            'summary' => 'Kelola posisi yang dibuka. Lowongan yang berstatus Tayang muncul di halaman Karir publik.',
            'access' => 'recruitment',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter Status', 'Draft, Tayang, atau Ditutup.'],
                    ['+ Tambah Lowongan', 'buat lowongan baru (akses Manage).'],
                    ['Lihat Publik', 'membuka halaman publik lowongan itu, seperti yang dilihat pelamar.'],
                    ['Edit', 'ubah isi atau status lowongan.'],
                ],
                'Perlu diketahui' => [
                    'Kolom Pelamar menunjukkan jumlah lamaran yang sudah masuk ke posisi itu.',
                    'Hanya lowongan berstatus Tayang yang terlihat di halaman Karir. Draft dan Ditutup tidak tampil.',
                ],
            ],
        ],

        'opening-form' => [
            'title' => 'Form Lowongan',
            'summary' => 'Isi atau ubah posisi yang dibuka.',
            'access' => 'recruitment',
            'sections' => [
                'Arti tiap isian' => [
                    ['Judul Posisi dan Divisi', 'nama posisi dan divisinya.'],
                    ['Tipe Kerja', 'Penuh Waktu, Paruh Waktu, Kontrak, atau Magang.'],
                    ['Deskripsi Pekerjaan dan Kualifikasi', 'teks yang dibaca pelamar di halaman publik. Kualifikasi opsional.'],
                    ['Status', 'Draft (belum tampil), Tayang (tampil di halaman Karir), atau Ditutup (tidak menerima lamaran).'],
                ],
                'Perlu diketahui' => [
                    'Link publik dibuat otomatis dari judul setelah lowongan disimpan.',
                ],
            ],
        ],

        'applications' => [
            'title' => 'Pelamar',
            'summary' => 'Semua lamaran yang masuk dari halaman Karir publik.',
            'access' => 'recruitment',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter', 'saring berdasarkan Status, Lowongan, atau cari nama/email pelamar, lalu klik Cari.'],
                    ['Detail', 'buka data lengkap pelamar untuk meninjau dan mengubah statusnya.'],
                ],
                'Arti status' => [
                    'Baru, Ditinjau, Interview, Ditawari, Diterima, dan Ditolak, sesuai tahap proses seleksi.',
                ],
            ],
        ],

        'application-detail' => [
            'title' => 'Detail Pelamar',
            'summary' => 'Data seorang pelamar, pesan motivasinya, dan tempat mencatat perkembangan seleksinya.',
            'access' => 'recruitment',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Ubah Status & Catatan', 'pilih status seleksi dan tulis catatan internal (tidak terlihat pelamar), lalu Simpan.'],
                    ['Terima & Buatkan Akun', 'muncul setelah status Diterima. Membuka form untuk membuat akun karyawan dari data pelamar.'],
                ],
                'Perlu diketahui' => [
                    'Kalau tampil "Sudah Jadi Karyawan", akun untuk pelamar ini sudah dibuat sehingga tidak perlu dibuat lagi.',
                ],
            ],
        ],

        'application-convert' => [
            'title' => 'Buatkan Akun Karyawan',
            'summary' => 'Membuat akun login karyawan dari data pelamar yang sudah diterima.',
            'access' => 'recruitment',
            'sections' => [
                'Arti tiap isian' => [
                    ['Nama dan Email', 'terisi dari lamaran, boleh diubah. Email dipakai untuk login.'],
                    ['Password', 'password awal akun.'],
                    ['Role dan Atasan Langsung', 'label jabatan dan atasan yang menyetujui izin, cuti, dan lembur orang ini.'],
                    ['Divisi dan Jabatan', 'terisi dari lowongan yang dilamar.'],
                    ['Tanggal Bergabung, Jatah Cuti, Tanggal Lahir', 'data kerja karyawan. Tanggal Lahir opsional.'],
                ],
                'Perlu diketahui' => [
                    'Pilih Role sesuai jabatan. Hak akses modul diatur terpisah oleh Owner lewat menu Karyawan, tombol Akses.',
                    'Minta karyawan baru mengganti password lewat menu Profil setelah login pertama.',
                ],
            ],
        ],

        // =============================================================
        // EXPORT & IMPORT
        // =============================================================

        'export-import' => [
            'title' => 'Export & Import',
            'summary' => 'Unduh data sebagai Excel atau PDF, dan masukkan data massal lewat template Excel. Kartu yang tampil mengikuti akses modul yang kamu punya.',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Export Excel atau PDF', 'membuka preview datanya dulu, baru diunduh. Beberapa PDF (slip Payroll, notulen rapat, rekap absensi per karyawan) menampilkan daftar pilihan, lalu PDF langsung terunduh.'],
                    ['Import', 'memasukkan banyak data lewat template Excel. Tersedia untuk Work Tracker, Manajemen Karyawan, KPI, dan Project Budgeting.'],
                ],
                'Perlu diketahui' => [
                    'Tombol bertanda "Segera Hadir" belum bisa dipakai.',
                    'Import membutuhkan akses Manage pada modul terkait. Manajemen Karyawan khusus Owner.',
                    'Data tidak langsung masuk saat file diunggah. Kamu selalu melihat preview dan mengonfirmasi dulu.',
                ],
            ],
        ],

        'export-preview' => [
            'title' => 'Preview Export',
            'summary' => 'Cek data yang akan diunduh sebelum download.',
            'sections' => [
                'Yang bisa dilakukan' => [
                    ['Filter dan Terapkan Filter', 'sempitkan data (periode, status, dan sebagainya), lalu klik Terapkan Filter.'],
                    ['Tabel preview', 'menampilkan baris data sesuai filter beserta jumlah barisnya.'],
                    ['Tombol download', 'mengunduh file sesuai filter yang sedang dipakai.'],
                ],
                'Perlu diketahui' => [
                    'Untuk PDF yang dibuat per dokumen, halaman ini berupa daftar pilihan. Pilih salah satu dan PDF langsung terunduh.',
                    'PDF rekap absensi meminta kamu memilih karyawan lebih dulu di filter.',
                    'Kalau tabel kosong, longgarkan filter atau periksa periodenya.',
                ],
            ],
        ],

        'import-upload' => [
            'title' => 'Import Data',
            'summary' => 'Dua langkah: unduh template, isi, lalu unggah kembali. Data belum masuk sampai kamu mengonfirmasi di halaman preview.',
            'sections' => [
                'Langkah' => [
                    ['1. Download Template', 'unduh template Excel kosong. Jangan ubah nama kolom di baris pertama. Baris contoh (huruf miring) boleh dihapus.'],
                    ['2. Upload File Terisi', 'format .xlsx, .xls, atau .csv, maksimal 5 MB, lalu klik "Lihat Preview".'],
                ],
                'Perlu diketahui' => [
                    'Kolom bertanda Wajib harus terisi. Kolom yang boleh kosong tertera di daftar kolom pada halaman ini.',
                    'Import hanya menambah data baru. Baris yang tidak valid akan ditandai di preview, bukan langsung ditolak seluruhnya.',
                ],
            ],
        ],

        'import-preview' => [
            'title' => 'Preview Import',
            'summary' => 'Cek dulu hasil pembacaan file sebelum data benar-benar masuk.',
            'sections' => [
                'Yang tampil' => [
                    ['Baris Valid', 'siap diimpor.'],
                    ['Baris Error', 'tidak ikut masuk ke database. Tiap baris menampilkan alasan errornya.'],
                ],
                'Yang bisa dilakukan' => [
                    ['Konfirmasi Import', 'memasukkan hanya baris valid ke database.'],
                    ['Upload Ulang', 'kembali ke halaman upload untuk mengunggah file yang sudah diperbaiki.'],
                ],
                'Perlu diketahui' => [
                    'Baris error dilewati begitu saja. Perbaiki di file lalu upload ulang kalau baris itu ingin ikut masuk.',
                    'Kalau tidak ada baris valid, tombol konfirmasi tidak tersedia. Perbaiki file lalu upload ulang.',
                ],
            ],
        ],

        // --- Manajer (Team Overview, README #40) ---
        'team-attendance' => [
            'title' => 'Absensi Tim',
            'summary' => 'Snapshot absensi hari ini untuk tim kamu — siapa yang belum absen, lagi cuti, atau lembur.',
            'sections' => [
                'Yang tampil' => [
                    ['Ringkasan atas', 'total anggota tim, sudah absen, belum absen, cuti/izin, dan lembur — semua untuk hari ini saja.'],
                    ['Tabel', 'status tiap orang, jam masuk, dan apakah lemburnya disetujui hari ini.'],
                ],
                'Perlu diketahui' => [
                    'Halaman ini snapshot hari ini saja, tidak bisa pilih tanggal lain atau koreksi jam. Untuk rekap sebulan penuh dan koreksi, pakai "Kelola Tim" (Rekap Absensi).',
                    'Yang tampil adalah dirimu sendiri + seluruh bawahan turunan (bukan cuma bawahan langsung). Owner melihat semua karyawan.',
                ],
            ],
        ],

        'team-work' => [
            'title' => 'Progress Kerja Tim',
            'summary' => 'Task aktif (belum Done) tiap anggota tim dari Work Tracker, diurutkan yang paling perlu di-follow-up.',
            'sections' => [
                'Yang tampil' => [
                    ['Badge merah "N overdue"', 'jumlah task yang sudah lewat due date, sesuai fokus KELEWAT di Work Tracker.'],
                    ['Badge abu "N task aktif"', 'total task yang belum Done.'],
                    ['Daftar task per orang', 'judul, project, dan badge fokus (sama seperti di board Work Tracker).'],
                ],
                'Perlu diketahui' => [
                    'Halaman ini cuma untuk dilihat. Untuk mengubah task, pindah ke Work Tracker (butuh akses modul work).',
                    'Urutan otomatis: yang overdue-nya paling banyak muncul paling atas.',
                ],
            ],
        ],

    ],
];