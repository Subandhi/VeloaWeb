<?php

namespace App\Http\Controllers;

use App\Models\AsesmenPengguna;
use App\Models\RencanaLatihan;
use App\Models\SesiLatihan;
use App\Models\TargetLatihan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class JourneyController extends Controller
{
    public ?int $id_pengguna = null;

    public ?int $id_target = null;

    public ?int $id_asesmen = null;

    public ?int $id_rencana = null;

    public ?string $fase = null;

    public ?int $minggu_ke = null;

    public ?int $id_sesi = null;

    public ?string $tanggal_baru = null;

    public ?string $waktu_baru = null;

    /**
     * Menampilkan halaman utama Perjalanan Latihan (Logic Sequence A).
     */
    public function index(): View
    {
        $this->id_pengguna = Auth::id();
        $asesmen = AsesmenPengguna::getByPengguna($this->id_pengguna);
        $target = TargetLatihan::getByPengguna($this->id_pengguna);

        if ($asesmen === null || $target === null) {
            return view('journey.index', $this->emptyDataJourney(
                'Target atau data asesmen perlu dilengkapi sebelum rencana latihan dapat ditampilkan.'
            ));
        }

        $this->id_asesmen = $asesmen->id_asesmen;
        $this->id_target = $target->id_target;

        $rencanaLatihan = RencanaLatihan::getByTargetAndAsesmen($this->id_target, $this->id_asesmen);

        if ($rencanaLatihan === null) {
            return view('journey.index', $this->emptyDataJourney(
                'Rencana latihan belum tersedia untuk target dan asesmenmu saat ini.'
            ));
        }

        $this->id_rencana = $rencanaLatihan->id_rencana;
        $semuaSesi = SesiLatihan::getByRencana($this->id_rencana);

        return view('journey.index', $this->buildDataJourney($rencanaLatihan, $semuaSesi, $semuaSesi));
    }

    /**
     * Memilih fase dan minggu latihan (Logic Sequence B).
     */
    public function filterFaseMinggu(int $id_rencana, ?string $fase = null, ?int $minggu_ke = null): View
    {
        $rencanaLatihan = $this->resolveOwnedRencana($id_rencana);
        if ($rencanaLatihan === null) {
            return view('journey.index', $this->emptyDataJourney(
                'Rencana latihan tidak ditemukan atau bukan milik akunmu.'
            ));
        }

        $request = request();
        $this->id_rencana = $rencanaLatihan->id_rencana;
        $this->fase = $fase ?? $request->query('fase');
        $mingguInput = $minggu_ke ?? $request->query('minggu_ke');
        $this->minggu_ke = $mingguInput !== null && $mingguInput !== '' ? (int) $mingguInput : null;

        $semuaSesi = SesiLatihan::getByRencana($this->id_rencana);
        $daftarSesi = SesiLatihan::getByFaseMinggu($this->id_rencana, $this->fase, $this->minggu_ke);
        $ringkasan = SesiLatihan::getDataRingkasanMingguan($this->id_rencana, $this->minggu_ke);

        $data = $this->buildDataJourney($rencanaLatihan, $semuaSesi, $daftarSesi);
        $data['faseTerpilih'] = $this->fase;
        $data['mingguTerpilih'] = $this->minggu_ke;
        $data['ringkasanBebanMingguan'] = $ringkasan;

        return view('journey.index', $data);
    }

    /**
     * Membuka kalender latihan (Logic Sequence C).
     */
    public function calendar(int $id_rencana): View
    {
        $rencanaLatihan = $this->resolveOwnedRencana($id_rencana);
        if ($rencanaLatihan === null) {
            return view('journey.index', $this->emptyDataJourney(
                'Rencana latihan tidak ditemukan atau bukan milik akunmu.'
            ));
        }

        $this->id_rencana = $rencanaLatihan->id_rencana;
        $daftarSesi = SesiLatihan::getByRencana($this->id_rencana);

        $data = $this->buildDataJourney($rencanaLatihan, $daftarSesi, $daftarSesi);
        $data['modeKalender'] = true;

        if (request()->boolean('batal')) {
            $data['pesanBatal'] = 'Perubahan jadwal dibatalkan. Jadwal sebelumnya tetap dipertahankan.';
        }

        return view('journey.index', $data);
    }

    /**
     * Menampilkan detail sesi dan formulir perubahan jadwal (Logic Sequence D langkah 1-5).
     */
    public function editSchedule(int $id_sesi): View
    {
        $this->id_sesi = $id_sesi;
        $sesiTerpilih = SesiLatihan::getById($id_sesi);

        if ($sesiTerpilih === null) {
            return view('journey.index', $this->emptyDataJourney('Sesi latihan tidak ditemukan.'));
        }

        $rencanaLatihan = $this->resolveOwnedRencana($sesiTerpilih->rencana_id);
        if ($rencanaLatihan === null) {
            abort(403, 'Kamu tidak memiliki akses ke sesi latihan ini.');
        }

        $this->id_rencana = $rencanaLatihan->id_rencana;
        $semuaSesi = SesiLatihan::getByRencana($this->id_rencana);

        $data = $this->buildDataJourney($rencanaLatihan, $semuaSesi, $semuaSesi);
        $data['modeKalender'] = true;
        $data['sesiTerpilih'] = $sesiTerpilih;
        $data['tanggalBaru'] = $sesiTerpilih->tanggal_sesi->format('Y-m-d');
        $data['waktuBaru'] = $sesiTerpilih->waktu_sesi ? substr((string) $sesiTerpilih->waktu_sesi, 0, 5) : '';

        return view('journey.index', $data);
    }

    /**
     * Memeriksa perubahan jadwal sebelum konfirmasi (Logic Sequence D langkah 6-10).
     */
    public function checkSchedule(int $id_rencana, int $id_sesi, ?string $tanggal_baru = null, ?string $waktu_baru = null): View
    {
        $rencanaLatihan = $this->resolveOwnedRencana($id_rencana);
        if ($rencanaLatihan === null) {
            abort(403, 'Kamu tidak memiliki akses ke rencana latihan ini.');
        }

        $sesiTerpilih = SesiLatihan::getById($id_sesi);
        if ($sesiTerpilih === null) {
            abort(404);
        }
        if ($sesiTerpilih->rencana_id !== $rencanaLatihan->id_rencana) {
            abort(403, 'Kamu tidak memiliki akses ke sesi latihan ini.');
        }

        $request = request();
        $this->id_rencana = $id_rencana;
        $this->id_sesi = $id_sesi;
        $this->tanggal_baru = $tanggal_baru ?? (string) $request->input('tanggal_baru', '');
        $this->waktu_baru = $waktu_baru ?? $request->input('waktu_baru');

        $hasilValidasi = $this->validateSchedule($this->tanggal_baru, $this->waktu_baru);
        $semuaSesi = SesiLatihan::getByRencana($this->id_rencana);

        $data = $this->buildDataJourney($rencanaLatihan, $semuaSesi, $semuaSesi);
        $data['modeKalender'] = true;
        $data['sesiTerpilih'] = $sesiTerpilih;
        $data['tanggalBaru'] = $this->tanggal_baru;
        $data['waktuBaru'] = $this->waktu_baru ?? '';

        if (! $hasilValidasi['valid']) {
            $data['pesanKesalahanJadwal'] = $hasilValidasi['errors'];

            return view('journey.index', $data);
        }

        $data['menungguKonfirmasi'] = true;

        return view('journey.index', $data);
    }

    /**
     * Self-call validasi tanggal dan waktu baru (Logic Sequence D langkah 8).
     *
     * @return array{valid: bool, errors: array<string, list<string>>}
     */
    public function validateSchedule(?string $tanggal_baru, ?string $waktu_baru): array
    {
        $validator = Validator::make(
            [
                'tanggal_baru' => $tanggal_baru,
                'waktu_baru' => $waktu_baru !== '' ? $waktu_baru : null,
            ],
            [
                'tanggal_baru' => ['required', 'date_format:Y-m-d'],
                'waktu_baru' => ['nullable', 'date_format:H:i'],
            ],
            [
                'tanggal_baru.required' => 'Tanggal sesi baru wajib diisi.',
                'tanggal_baru.date_format' => 'Format tanggal sesi baru tidak valid.',
                'waktu_baru.date_format' => 'Format waktu sesi baru tidak valid (HH:MM).',
            ],
        );

        return [
            'valid' => ! $validator->fails(),
            'errors' => $validator->errors()->toArray(),
        ];
    }

    /**
     * Mengonfirmasi dan menyimpan perubahan jadwal (Logic Sequence E).
     */
    public function confirmSchedule(int $id_rencana, int $id_sesi, ?string $tanggal_baru = null, ?string $waktu_baru = null): View
    {
        $rencanaLatihan = $this->resolveOwnedRencana($id_rencana);
        if ($rencanaLatihan === null) {
            abort(403, 'Kamu tidak memiliki akses ke rencana latihan ini.');
        }

        $sesiTerpilih = SesiLatihan::getById($id_sesi);
        if ($sesiTerpilih === null) {
            abort(404);
        }
        if ($sesiTerpilih->rencana_id !== $rencanaLatihan->id_rencana) {
            abort(403, 'Kamu tidak memiliki akses ke sesi latihan ini.');
        }

        $request = request();
        $this->id_rencana = $id_rencana;
        $this->id_sesi = $id_sesi;
        $this->tanggal_baru = $tanggal_baru ?? (string) $request->input('tanggal_baru', '');
        $this->waktu_baru = $waktu_baru ?? $request->input('waktu_baru');

        $hasilValidasi = $this->validateSchedule($this->tanggal_baru, $this->waktu_baru);
        if (! $hasilValidasi['valid']) {
            $semuaSesi = SesiLatihan::getByRencana($this->id_rencana);
            $data = $this->buildDataJourney($rencanaLatihan, $semuaSesi, $semuaSesi);
            $data['modeKalender'] = true;
            $data['sesiTerpilih'] = $sesiTerpilih;
            $data['tanggalBaru'] = $this->tanggal_baru;
            $data['waktuBaru'] = $this->waktu_baru ?? '';
            $data['pesanKesalahanJadwal'] = $hasilValidasi['errors'];

            return view('journey.index', $data);
        }

        $berhasil = SesiLatihan::updateJadwal($this->id_sesi, $this->tanggal_baru, $this->waktu_baru);
        $kalenderTerbaru = SesiLatihan::getByRencana($this->id_rencana);

        $data = $this->buildDataJourney($rencanaLatihan, $kalenderTerbaru, $kalenderTerbaru);
        $data['modeKalender'] = true;

        if (! $berhasil) {
            $data['pesanGagalSimpan'] = 'Perubahan jadwal gagal disimpan. Jadwal sebelumnya tetap dipertahankan.';

            return view('journey.index', $data);
        }

        $data['pesanStatus'] = 'Jadwal sesi latihan berhasil diperbarui.';

        return view('journey.index', $data);
    }

    /**
     * Pastikan rencana latihan milik pengguna yang sedang masuk.
     */
    private function resolveOwnedRencana(int $id_rencana): ?RencanaLatihan
    {
        $this->id_pengguna = Auth::id();
        $asesmen = AsesmenPengguna::getByPengguna($this->id_pengguna);
        $target = TargetLatihan::getByPengguna($this->id_pengguna);

        if ($asesmen === null || $target === null) {
            return null;
        }

        $rencana = RencanaLatihan::getByTargetAndAsesmen($target->id_target, $asesmen->id_asesmen);
        if ($rencana === null || $rencana->id_rencana !== $id_rencana) {
            return null;
        }

        return $rencana;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyDataJourney(string $pesan): array
    {
        return [
            'rencanaLatihan' => null,
            'daftarFase' => collect(),
            'daftarMinggu' => collect(),
            'faseTerpilih' => null,
            'mingguTerpilih' => null,
            'ringkasanBebanMingguan' => null,
            'daftarSesi' => collect(),
            'tanggalSesi' => null,
            'waktuSesi' => null,
            'statusSesi' => null,
            'sesiTerpilih' => null,
            'tanggalBaru' => null,
            'waktuBaru' => null,
            'garisWaktuFase' => collect(),
            'pesanKosong' => $pesan,
        ];
    }

    /**
     * @param  Collection<int, SesiLatihan>  $semuaSesi
     * @param  Collection<int, SesiLatihan>  $daftarSesi
     * @return array<string, mixed>
     */
    private function buildDataJourney(RencanaLatihan $rencanaLatihan, Collection $semuaSesi, Collection $daftarSesi): array
    {
        $pertama = $daftarSesi->first();

        $garisWaktuFase = $semuaSesi->groupBy('fase')->map(function (Collection $items, string $namaFase): array {
            return [
                'fase' => $namaFase,
                'minggu_awal' => $items->min('minggu_ke'),
                'minggu_akhir' => $items->max('minggu_ke'),
                'jumlah_sesi' => $items->count(),
                'total_durasi' => (int) $items->sum('durasi_menit'),
            ];
        })->values();

        return [
            'rencanaLatihan' => $rencanaLatihan,
            'daftarFase' => $semuaSesi->pluck('fase')->unique()->values(),
            'daftarMinggu' => $semuaSesi->pluck('minggu_ke')->unique()->sort()->values(),
            'faseTerpilih' => null,
            'mingguTerpilih' => null,
            'ringkasanBebanMingguan' => SesiLatihan::getDataRingkasanMingguan($rencanaLatihan->id_rencana, null),
            'daftarSesi' => $daftarSesi,
            'tanggalSesi' => $pertama?->tanggal_sesi,
            'waktuSesi' => $pertama?->waktu_sesi,
            'statusSesi' => $pertama?->status_sesi,
            'sesiTerpilih' => null,
            'tanggalBaru' => null,
            'waktuBaru' => null,
            'garisWaktuFase' => $garisWaktuFase,
        ];
    }
}
