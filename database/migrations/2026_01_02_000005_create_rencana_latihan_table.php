<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel rencana_latihan (ERD 4.5).
     *
     * Rencana latihan yang disusun dari satu target aktif dan satu asesmen
     * aktif. ERD menetapkan UNIQUE pada `target_id` dan `asesmen_id`,
     * sehingga satu target dan satu asesmen masing-masing hanya menjadi
     * dasar satu rencana aktif.
     */
    public function up(): void
    {
        Schema::create('rencana_latihan', function (Blueprint $table) {
            $table->bigIncrements('id_rencana');
            $table->unsignedBigInteger('target_id')->unique();
            $table->unsignedBigInteger('asesmen_id')->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            $table->foreign('target_id')->references('id_target')->on('target_latihan')->cascadeOnDelete();
            $table->foreign('asesmen_id')->references('id_asesmen')->on('asesmen_pengguna')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_latihan');
    }
};
