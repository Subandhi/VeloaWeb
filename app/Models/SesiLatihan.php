<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SesiLatihan extends Model
{
    public const STATUS_TERENCANA = 'terencana';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_TERLEWAT = 'terlewat';

    public const STATUS_DIUBAH = 'diubah';

    /**
     * @var list<string>
     */
    public const DAFTAR_STATUS = [
        self::STATUS_TERENCANA,
        self::STATUS_SELESAI,
        self::STATUS_TERLEWAT,
        self::STATUS_DIUBAH,
    ];

    /**
     * @var list<string>
     */
    public const STATUS_DITANDAI_LOG = [
        self::STATUS_TERLEWAT,
        self::STATUS_DIUBAH,
    ];

    /**
     * Tabel sesi_latihan sesuai ERD SRS.
     */
    protected $table = 'sesi_latihan';

    protected $primaryKey = 'id_sesi';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'rencana_id',
        'fase',
        'minggu_ke',
        'tanggal_sesi',
        'waktu_sesi',
        'tujuan_sesi',
        'durasi_menit',
        'intensitas',
        'tips_latihan',
        'instruksi_pemanasan',
        'instruksi_latihan_inti',
        'instruksi_pendinginan',
        'status_sesi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minggu_ke' => 'integer',
            'tanggal_sesi' => 'date',
            'durasi_menit' => 'integer',
        ];
    }

    public function rencanaLatihan(): BelongsTo
    {
        return $this->belongsTo(RencanaLatihan::class, 'rencana_id', 'id_rencana');
    }

    public function catatanAktivitas(): HasOne
    {
        return $this->hasOne(CatatanAktivitas::class, 'sesi_id', 'id_sesi');
    }

    /**
     * Pemetaan atribut `id_rencana` pada Logic Class ke kolom `rencana_id`.
     */
    protected function idRencana(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->rencana_id);
    }

    /**
     * Pemetaan atribut `instruksi_latihan` pada Logic Class ke kolom aktual instruksi sesi.
     */
    protected function instruksiLatihan(): Attribute
    {
        return Attribute::get(function (): string {
            $bagian = array_filter([
                $this->instruksi_pemanasan ? 'Pemanasan: '.$this->instruksi_pemanasan : null,
                $this->instruksi_latihan_inti ? 'Latihan Inti: '.$this->instruksi_latihan_inti : null,
                $this->instruksi_pendinginan ? 'Pendinginan: '.$this->instruksi_pendinginan : null,
            ]);

            return implode("\n", $bagian);
        });
    }

    /**
     * Ambil seluruh sesi latihan berdasarkan rencana (Logic Class VLO-004).
     *
     * @return Collection<int, self>
     */
    public static function getByRencana(int $id_rencana): Collection
    {
        return static::where('rencana_id', $id_rencana)
            ->orderBy('tanggal_sesi')
            ->orderBy('waktu_sesi')
            ->orderBy('id_sesi')
            ->get();
    }

    /**
     * Ambil daftar sesi berdasarkan rencana, fase, dan minggu (Logic Class VLO-004).
     *
     * @return Collection<int, self>
     */
    public static function getByFaseMinggu(int $id_rencana, ?string $fase, ?int $minggu_ke): Collection
    {
        return static::where('rencana_id', $id_rencana)
            ->when($fase !== null && $fase !== '', fn ($q) => $q->where('fase', $fase))
            ->when($minggu_ke !== null && $minggu_ke > 0, fn ($q) => $q->where('minggu_ke', $minggu_ke))
            ->orderBy('tanggal_sesi')
            ->orderBy('waktu_sesi')
            ->orderBy('id_sesi')
            ->get();
    }

    /**
     * Ambil ringkasan beban latihan mingguan dari durasi & intensitas sesi aktual (Logic Class VLO-004).
     *
     * @return array{jumlah_sesi: int, total_durasi_menit: int, sebaran_intensitas: array<string, int>}
     */
    public static function getDataRingkasanMingguan(int $id_rencana, ?int $minggu_ke): array
    {
        $sesi = static::where('rencana_id', $id_rencana)
            ->when($minggu_ke !== null && $minggu_ke > 0, fn ($q) => $q->where('minggu_ke', $minggu_ke))
            ->get(['durasi_menit', 'intensitas']);

        $sebaran = [];
        foreach ($sesi as $item) {
            $kunci = $item->intensitas;
            $sebaran[$kunci] = ($sebaran[$kunci] ?? 0) + 1;
        }

        return [
            'jumlah_sesi' => $sesi->count(),
            'total_durasi_menit' => (int) $sesi->sum('durasi_menit'),
            'sebaran_intensitas' => $sebaran,
        ];
    }

    /**
     * Ambil detail satu sesi latihan berdasarkan ID (Logic Class VLO-004).
     */
    public static function getById(int $id_sesi): ?self
    {
        return static::find($id_sesi);
    }

    /**
     * Batasi sesi latihan pada rencana, target, dan asesmen milik pengguna.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeMilikPengguna(Builder $query, int $id_pengguna): Builder
    {
        return $query
            ->whereHas('rencanaLatihan.targetLatihan', fn (Builder $target) => $target->where('pengguna_id', $id_pengguna))
            ->whereHas('rencanaLatihan.asesmenPengguna', fn (Builder $asesmen) => $asesmen->where('pengguna_id', $id_pengguna));
    }

    /**
     * Ambil seluruh sesi milik pengguna pada tanggal berjalan (VLO-005).
     *
     * @return Collection<int, self>
     */
    public static function getByTanggalMilikPengguna(string $tanggal, int $id_pengguna): Collection
    {
        return static::query()
            ->whereDate('tanggal_sesi', $tanggal)
            ->milikPengguna($id_pengguna)
            ->orderBy('waktu_sesi')
            ->orderBy('id_sesi')
            ->get();
    }

    /**
     * Ambil seluruh sesi milik pengguna, terbaru lebih dahulu, untuk pilihan Log.
     *
     * @return Collection<int, self>
     */
    public static function getMilikPengguna(int $id_pengguna): Collection
    {
        return static::query()
            ->milikPengguna($id_pengguna)
            ->orderByDesc('tanggal_sesi')
            ->orderByDesc('waktu_sesi')
            ->orderByDesc('id_sesi')
            ->get();
    }

    /**
     * Periksa apakah sesi dimiliki oleh pengguna melalui rencana, target, dan asesmen.
     */
    public function dimilikiOleh(int $id_pengguna): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->milikPengguna($id_pengguna)
            ->exists();
    }

    /**
     * Perbarui status sesi yang sudah lolos validasi kepemilikan dan pilihan status.
     */
    public function perbaruiStatus(string $status): bool
    {
        try {
            $this->status_sesi = $status;

            return $this->save();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Perbarui tanggal, waktu, dan status sesi pada baris yang sama (Logic Class VLO-004).
     */
    public static function updateJadwal(int $id_sesi, string $tanggal_baru, ?string $waktu_baru): bool
    {
        try {
            return DB::transaction(function () use ($id_sesi, $tanggal_baru, $waktu_baru): bool {
                $sesi = static::find($id_sesi);
                if ($sesi === null) {
                    return false;
                }

                $sesi->tanggal_sesi = $tanggal_baru;
                $sesi->waktu_sesi = $waktu_baru !== null && $waktu_baru !== '' ? $waktu_baru : null;
                $sesi->status_sesi = 'diubah';

                if (! $sesi->save()) {
                    throw new RuntimeException('Gagal menyimpan pembaruan jadwal sesi latihan.');
                }

                return true;
            });
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
