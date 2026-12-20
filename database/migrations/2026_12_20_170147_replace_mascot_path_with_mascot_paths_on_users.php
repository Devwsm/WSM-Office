<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * replace_mascot_path_with_mascot_paths_on_users
 * ---------------------------------------------------------------------
 * 2026-12-19 — Maskot attendance kini bisa diganti PER MOOD (5 pose), bukan satu
 * gambar untuk semua. Kolom `mascot_path` (satu string) diganti `mascot_paths`
 * (JSON: mood => path file di disk private).
 *
 * Data lama aman: karyawan yang sudah punya satu maskot sendiri mendapatkan
 * gambar yang sama di kelima mood (tampilannya tidak berubah), lalu bisa
 * diganti per mood di Profile. File tidak disalin; beberapa mood boleh menunjuk
 * path yang sama (ProfileController hanya menghapus file kalau sudah tidak ada
 * mood lain yang memakainya).
 * ---------------------------------------------------------------------
 */
return new class extends Migration
{
    private const MOODS = ['kerja', 'makan', 'riset', 'deadline', 'pulang'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('mascot_paths')->nullable()->after('avatar_path');
        });

        DB::table('users')->whereNotNull('mascot_path')->orderBy('id')->each(function ($user) {
            DB::table('users')->where('id', $user->id)->update([
                'mascot_paths' => json_encode(array_fill_keys(self::MOODS, $user->mascot_path)),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('mascot_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mascot_path')->nullable()->after('avatar_path');
        });

        DB::table('users')->whereNotNull('mascot_paths')->orderBy('id')->each(function ($user) {
            $paths = array_values(array_filter((array) json_decode($user->mascot_paths, true)));

            DB::table('users')->where('id', $user->id)->update(['mascot_path' => $paths[0] ?? null]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('mascot_paths');
        });
    }
};