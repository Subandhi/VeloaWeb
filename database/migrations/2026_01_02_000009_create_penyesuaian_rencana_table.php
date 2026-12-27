<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel penyesuaian_rencana (ERD 4.9).
     *
     * Menyimpan snapshot rencana sebelum dan sesudah usulan penyesuaian
     * beserta keputusan pengguna.
     */
    public function up(): void
    {
        Schema::create('penyesuaian_rencana', function (Blueprint $table) {
            $table->bigIncrements('id_penyesuaian');
            $table->unsignedBigInteger('rencana_id');
            $table->dateTime('tanggal_usulan');
            $table->json('rencana_sebelum');
            $table->json('rencana_sesudah');
            $table->enum('keputusan', ['menunggu', 'diterima', 'diubah', 'ditolak']);
            $table->dateTime('tanggal_keputusan')->nullable();

            $table->foreign('rencana_id')->references('id_rencana')->on('rencana_latihan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_rencana');
    }
};
