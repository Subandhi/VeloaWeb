<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel sesi_latihan (ERD 4.6).
     *
     * Setiap sesi dalam rencana, termasuk jadwal dan detail instruksi.
     * `status_sesi` memakai ENUM sesuai ERD, bukan VARCHAR.
     */
    public function up(): void
    {
        Schema::create('sesi_latihan', function (Blueprint $table) {
            $table->bigIncrements('id_sesi');
            $table->unsignedBigInteger('rencana_id');
            $table->string('fase', 30);
            $table->unsignedTinyInteger('minggu_ke');
            $table->date('tanggal_sesi');
            $table->time('waktu_sesi')->nullable();
            $table->string('tujuan_sesi', 255);
            $table->unsignedSmallInteger('durasi_menit');
            $table->string('intensitas', 30);
            $table->text('tips_latihan')->nullable();
            $table->text('instruksi_pemanasan')->nullable();
            $table->text('instruksi_latihan_inti');
            $table->text('instruksi_pendinginan')->nullable();
            $table->enum('status_sesi', ['terencana', 'selesai', 'terlewat', 'diubah'])->default('terencana');

            $table->foreign('rencana_id')->references('id_rencana')->on('rencana_latihan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_latihan');
    }
};
