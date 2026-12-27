<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanAktivitas extends Model
{
    public const METODE_MANUAL = 'manual';

    public const METODE_RECORD = 'record';

    /**
     * @var list<string>
     */
    public const DAFTAR_METODE = [self::METODE_MANUAL, self::METODE_RECORD];

    public const RPE_MIN = 0;

    public const RPE_MAX = 10;

    public const RPE_SKALA = 'CR-10';

    public const DURASI_MAKS_DETIK = 4294967295;

    public const DURASI_MAKS_MENIT = 71582788;

    protected $table = 'catatan_aktivitas';

    protected $primaryKey = 'id_aktivitas';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pengguna_id',
        'sesi_id',
        'tanggal_aktivitas',
        'jarak_km',
        'durasi_detik',
        'rpe',
        'metode_pencatatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pengguna_id' => 'integer',
            'sesi_id' => 'integer',
            'tanggal_aktivitas' => 'datetime',
            'jarak_km' => 'decimal:2',
            'durasi_detik' => 'integer',
            'rpe' => 'integer',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id', 'id');
    }

    public function sesiLatihan(): BelongsTo
    {
        return $this->belongsTo(SesiLatihan::class, 'sesi_id', 'id_sesi');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeMilikPengguna(Builder $query, int $id_pengguna): Builder
    {
        return $query->where('pengguna_id', $id_pengguna);
    }

    /**
     * @return Collection<int, self>
     */
    public static function getByPengguna(int $id_pengguna): Collection
    {
        return static::query()
            ->with('sesiLatihan')
            ->milikPengguna($id_pengguna)
            ->orderByDesc('tanggal_aktivitas')
            ->orderByDesc('id_aktivitas')
            ->get();
    }

    public static function getByIdMilikPengguna(int $id_aktivitas, int $id_pengguna): ?self
    {
        return static::query()
            ->with('sesiLatihan')
            ->milikPengguna($id_pengguna)
            ->whereKey($id_aktivitas)
            ->first();
    }

    public function dimilikiOleh(int $id_pengguna): bool
    {
        return $this->pengguna_id === $id_pengguna;
    }

    public function durasiTerformat(): string
    {
        $total = max(0, $this->durasi_detik);
        $jam = intdiv($total, 3600);
        $menit = intdiv($total % 3600, 60);
        $detik = $total % 60;

        if ($jam > 0) {
            return $jam.' jam '.$menit.' menit '.$detik.' detik';
        }

        return $menit.' menit '.$detik.' detik';
    }
}
