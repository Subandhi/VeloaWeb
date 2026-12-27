<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel tinjauan_mingguan (ERD 4.8).
     *
     * Umpan balik yang disimpan untuk setiap periode tinjauan.
     */
    public function up(): void
    {
        Schema::create('tinjauan_mingguan', function (Blueprint $table) {
            $table->bigIncrements('id_tinjauan');
            $table->unsignedBigInteger('rencana_id');
            $table->date('minggu_mulai');
            $table->date('minggu_selesai');
            $table->text('umpan_balik');
            $table->dateTime('tanggal_tinjauan');

            $table->foreign('rencana_id')->references('id_rencana')->on('rencana_latihan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tinjauan_mingguan');
    }
};
