<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AsesmenPengguna extends Model
{
    /**
     * Tabel asesmen pengguna sesuai ERD SRS.
     *
     * ERD tidak mencantumkan created_at/updated_at, sehingga timestamps
     * dimatikan agar kolom yang tidak ada tidak ikut diakses.
     */
    protected $table = 'asesmen_pengguna';

    protected $primaryKey = 'id_asesmen';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pengguna_id',
        'pengalaman',
        'riwayat_latihan',
        'ketersediaan_waktu',
        'tanggal_asesmen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_asesmen' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function rencanaLatihan(): HasOne
    {
        return $this->hasOne(RencanaLatihan::class, 'asesmen_id', 'id_asesmen');
    }

    /**
     * Pemetaan atribut `id_pengguna` pada Logic Class ke kolom `pengguna_id`.
     */
    protected function idPengguna(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->pengguna_id);
    }

    /**
     * Ambil data asesmen berdasarkan identitas pengguna (Logic Class VLO-004).
     */
    public static function getByPengguna(int $id_pengguna): ?self
    {
        return static::where('pengguna_id', $id_pengguna)->first();
    }
}
