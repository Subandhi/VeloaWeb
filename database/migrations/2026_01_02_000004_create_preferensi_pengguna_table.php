<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel preferensi_pengguna (ERD 4.4).
     *
     * Pasangan nama/nilai preferensi milik pengguna. Satu pengguna boleh
     * memiliki banyak preferensi.
     */
    public function up(): void
    {
        Schema::create('preferensi_pengguna', function (Blueprint $table) {
            $table->bigIncrements('id_preferensi');
            $table->unsignedBigInteger('pengguna_id');
            $table->string('nama_preferensi', 50);
            $table->string('nilai_preferensi', 255);

            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferensi_pengguna');
    }
};
