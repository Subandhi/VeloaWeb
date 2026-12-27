<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $attributes = [
        'role' => 'user',
    ];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Profil pengguna pada tabel `user_profiles`.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Asesmen kemampuan aktif pengguna (VLO-003).
     *
     * ERD membatasi satu asesmen aktif per pengguna melalui UNIQUE pada
     * `asesmen_pengguna.pengguna_id`, sehingga relasinya hasOne.
     */
    public function asesmenPengguna(): HasOne
    {
        return $this->hasOne(AsesmenPengguna::class, 'pengguna_id');
    }

    /**
     * Target latihan aktif pengguna (VLO-002).
     *
     * ERD membatasi satu target aktif per pengguna melalui UNIQUE pada
     * `target_latihan.pengguna_id`, sehingga relasinya hasOne.
     */
    public function targetLatihan(): HasOne
    {
        return $this->hasOne(TargetLatihan::class, 'pengguna_id');
    }

    /**
     * Apakah pengguna sudah menyelesaikan asesmen awal.
     *
     * Sumber data asesmen utama adalah tabel `asesmen_pengguna` yang juga
     * dibaca oleh Veloa Gap dan Veloa Journey.
     */
    public function hasCompletedAssessment(): bool
    {
        return $this->asesmenPengguna()->exists();
    }
}
