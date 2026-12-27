<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel asesmen_pengguna (ERD 4.2).
     *
     * Menyimpan jawaban asesmen yang membentuk profil kemampuan pengguna.
     * Satu pengguna memiliki paling banyak satu asesmen aktif.
     */
    public function up(): void
    {
        Schema::create('asesmen_pengguna', function (Blueprint $table) {
            $table->bigIncrements('id_asesmen');
            $table->unsignedBigInteger('pengguna_id')->unique();
            $table->string('pengalaman', 30);
            $table->text('riwayat_latihan');
            $table->string('ketersediaan_waktu', 255);
            $table->dateTime('tanggal_asesmen');

            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asesmen_pengguna');
    }
};
