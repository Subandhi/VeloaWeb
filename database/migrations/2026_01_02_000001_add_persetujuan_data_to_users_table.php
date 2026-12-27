<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom persetujuan penggunaan data pada tabel akun.
     *
     * ERD menempatkan `persetujuan_data` TINYINT(1) NOT NULL pada tabel
     * pengguna tanpa nilai default. Pada project ini tabel akun diwakili
     * `users` (keputusan Sprint 1), dan alur registrasi yang sudah berjalan
     * tidak mengirim kolom ini. Karena itu diberikan DEFAULT 0 agar
     * registrasi tidak gagal; nilai sebenarnya diisi oleh alur asesmen.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('persetujuan_data')->default(false)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('persetujuan_data');
        });
    }
};
