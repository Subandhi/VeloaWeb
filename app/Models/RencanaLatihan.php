<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RencanaLatihan extends Model
{
    /**
     * Tabel rencana_latihan sesuai ERD SRS.
     *
     * Catatan SRS: Logic Class mencantumkan `status_rencana`, tetapi
     * struktur database aktual tidak memiliki kolom tersebut.
     */
    protected $table = 'rencana_latihan';

    protected $primaryKey = 'id_rencana';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'target_id',
        'asesmen_id',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function targetLatihan(): BelongsTo
    {
        return $this->belongsTo(TargetLatihan::class, 'target_id', 'id_target');
    }

    public function asesmenPengguna(): BelongsTo
    {
        return $this->belongsTo(AsesmenPengguna::class, 'asesmen_id', 'id_asesmen');
    }

    public function sesiLatihan(): HasMany
    {
        return $this->hasMany(SesiLatihan::class, 'rencana_id', 'id_rencana');
    }

    /**
     * Pemetaan atribut `id_target` pada Logic Class ke kolom `target_id`.
     */
    protected function idTarget(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->target_id);
    }

    /**
     * Pemetaan atribut `id_asesmen` pada Logic Class ke kolom `asesmen_id`.
     */
    protected function idAsesmen(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->asesmen_id);
    }

    /**
     * Ambil rencana latihan berdasarkan ID target dan ID asesmen (Logic Class VLO-004).
     */
    public static function getByTargetAndAsesmen(int $id_target, int $id_asesmen): ?self
    {
        return static::where('target_id', $id_target)
            ->where('asesmen_id', $id_asesmen)
            ->first();
    }
}
