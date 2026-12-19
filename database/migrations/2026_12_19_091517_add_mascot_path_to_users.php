<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * add_mascot_path_to_users
 * ---------------------------------------------------------------------
 * 2026-12-19 — Maskot attendance buatan sendiri. Karyawan boleh mengunggah
 * gambar sendiri untuk menggantikan maskot bawaan WSM di kartu absen Home
 * (Profile -> Maskot Attendance). File disimpan di disk private lewat
 * PrivateFile (folder `mascots`).
 *
 * Hanya menambah satu kolom nullable; NULL = pakai maskot bawaan.
 * Tidak mengubah/menghapus data lama.
 * ---------------------------------------------------------------------
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mascot_path')->nullable()->after('avatar_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('mascot_path');
        });
    }
};