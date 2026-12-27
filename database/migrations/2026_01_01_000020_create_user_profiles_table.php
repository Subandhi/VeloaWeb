<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profil kemampuan awal pengguna (asesmen Veloa Start).
     *
     * Satu pengguna memiliki paling banyak satu profil; kolom mengikuti
     * data asesmen pada SRS VLO-001: pengalaman, riwayat latihan, dan
     * ketersediaan waktu.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('experience', 30)->nullable();
            $table->text('training_history')->nullable();
            $table->string('time_availability')->nullable();
            $table->unsignedTinyInteger('assessment_step')->default(1);
            $table->timestamp('assessment_completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
