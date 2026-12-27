<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel catatan_aktivitas (ERD 4.7).
     *
     * `sesi_id` nullable agar aktivitas mandiri dapat dicatat tanpa sesi
     * terencana, dan UNIQUE agar satu sesi paling banyak punya satu catatan.
     * MySQL mengizinkan banyak nilai NULL pada unique index, sehingga
     * aktivitas mandiri tetap dapat disimpan berkali-kali.
     */
    public function up(): void
    {
        Schema::create('catatan_aktivitas', function (Blueprint $table) {
            $table->bigIncrements('id_aktivitas');
            $table->unsignedBigInteger('pengguna_id');
            $table->unsignedBigInteger('sesi_id')->nullable()->unique();
            $table->dateTime('tanggal_aktivitas');
            $table->decimal('jarak_km', 7, 2);
            $table->unsignedInteger('durasi_detik');
            $table->unsignedTinyInteger('rpe');
            $table->enum('metode_pencatatan', ['manual', 'record']);

            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('sesi_id')->references('id_sesi')->on('sesi_latihan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_aktivitas');
    }
};
