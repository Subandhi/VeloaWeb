<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TargetLatihan extends Model
{
    /**
     * Tabel target latihan sesuai ERD SRS.
     *
     * ERD tidak mencantumkan created_at/updated_at, sehingga timestamps
     * dimatikan agar kolom yang tidak ada tidak ikut diakses.
     */
    protected $table = 'target_latihan';

    protected $primaryKey = 'id_target';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pengguna_id',
        'olahraga',
        'jarak_target_km',
        'tanggal_perlombaan',
        'target_waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jarak_target_km' => 'decimal:2',
            'tanggal_perlombaan' => 'date',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function rencanaLatihan(): HasOne
    {
        return $this->hasOne(RencanaLatihan::class, 'target_id', 'id_target');
    }

    /**
     * Pemetaan atribut `id_pengguna` pada Logic Class ke kolom `pengguna_id`.
     */
    protected function idPengguna(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->pengguna_id);
    }

    /**
     * Pemetaan atribut `jarak_target` pada Logic Class ke kolom aktual `jarak_target_km`.
     */
    protected function jarakTarget(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->jarak_target_km !== null ? (string) $this->jarak_target_km : null);
    }

    /**
     * Ambil data target latihan berdasarkan identitas pengguna (Logic Class VLO-004).
     */
    public static function getByPengguna(int $id_pengguna): ?self
    {
        return static::where('pengguna_id', $id_pengguna)->first();
    }

    /**
     * Jumlah hari menuju tanggal perlombaan.
     *
     * Nilai negatif berarti tanggal perlombaan sudah lewat.
     */
    public function hariMenujuPerlombaan(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->tanggal_perlombaan->startOfDay(), false);
    }

    /**
     * Apakah tanggal perlombaan sudah lewat.
     */
    public function sudahLewat(): bool
    {
        return $this->hariMenujuPerlombaan() < 0;
    }

    /**
     * Target waktu dalam format jam:menit:detik.
     */
    public function targetWaktuTerformat(): string
    {
        return substr((string) $this->target_waktu, 0, 8);
    }
}
