<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel target_latihan (ERD 4.3).
     *
     * Target latihan aktif pengguna. Satu pengguna memiliki paling banyak
     * satu target aktif, ditegakkan dengan UNIQUE pada `pengguna_id`.
     */
    public function up(): void
    {
        Schema::create('target_latihan', function (Blueprint $table) {
            $table->bigIncrements('id_target');
            $table->unsignedBigInteger('pengguna_id')->unique();
            $table->string('olahraga', 50);
            $table->decimal('jarak_target_km', 6, 2);
            $table->date('tanggal_perlombaan');
            $table->time('target_waktu');

            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_latihan');
    }
};
