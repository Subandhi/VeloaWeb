<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManualActivityRequest;
use App\Http\Requests\RecordActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Http\Requests\UpdateSessionStatusRequest;
use App\Models\CatatanAktivitas;
use App\Models\SesiLatihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class LogController extends Controller
{
    /**
     * Tampilkan riwayat aktivitas, formulir manual/Record, dan penandaan status sesi.
     */
    public function index(Request $request): View|Response
    {
        $data = $this->dataHalamanLog($request);
        $sesiParam = $request->query('sesi');

        if ($sesiParam === null || $sesiParam === '') {
            return view('log.index', $data);
        }

        $idSesi = is_string($sesiParam) && ctype_digit($sesiParam) ? (int) $sesiParam : 0;
        $sesi = $idSesi > 0 ? SesiLatihan::getById($idSesi) : null;

        if ($sesi === null) {
            $data['pesanSesi'] = 'Sesi latihan yang akan dicatat tidak ditemukan atau sudah tidak tersedia.';

            return view('log.index', $data);
        }

        if (! $sesi->dimilikiOleh($request->user()->id)) {
            $data['pesanSesi'] = 'Akses sesi ditolak. Kamu tidak memiliki akses ke sesi latihan ini.';

            return response()->view('log.index', $data, 403);
        }

        $data['sesiTerkait'] = $sesi;

        return view('log.index', $data);
    }

    /**
     * Simpan catatan aktivitas yang diisi secara manual.
     */
    public function storeManual(ManualActivityRequest $request): RedirectResponse
    {
        $aktivitas = new CatatanAktivitas;
        $aktivitas->pengguna_id = $request->user()->id;
        $aktivitas->sesi_id = $request->validated('sesi_id') !== null
            ? (int) $request->validated('sesi_id')
            : null;
        $aktivitas->tanggal_aktivitas = $request->validated('tanggal_aktivitas');
        $aktivitas->jarak_km = $request->validated('jarak_km');
        $aktivitas->durasi_detik = $request->durasiTotalDetik();
        $aktivitas->rpe = (int) $request->validated('rpe');
        $aktivitas->metode_pencatatan = CatatanAktivitas::METODE_MANUAL;

        return $this->simpanAktivitas($aktivitas, 'Aktivitas manual berhasil disimpan.');
    }

    /**
     * Simpan catatan aktivitas hasil perekaman GPS di browser.
     */
    public function storeRecord(RecordActivityRequest $request): RedirectResponse
    {
        $aktivitas = new CatatanAktivitas;
        $aktivitas->pengguna_id = $request->user()->id;
        $aktivitas->sesi_id = $request->validated('sesi_id') !== null
            ? (int) $request->validated('sesi_id')
            : null;
        $aktivitas->tanggal_aktivitas = $request->validated('tanggal_aktivitas');
        $aktivitas->jarak_km = $request->validated('jarak_km');
        $aktivitas->durasi_detik = (int) $request->validated('durasi_detik');
        $aktivitas->rpe = (int) $request->validated('rpe');
        $aktivitas->metode_pencatatan = CatatanAktivitas::METODE_RECORD;

        return $this->simpanAktivitas($aktivitas, 'Aktivitas hasil Record berhasil disimpan.');
    }

    /**
     * Tampilkan formulir pengubahan catatan milik pengguna.
     */
    public function edit(Request $request, int $id_aktivitas): View
    {
        $aktivitas = CatatanAktivitas::getByIdMilikPengguna($id_aktivitas, $request->user()->id);

        if ($aktivitas === null) {
            abort(404);
        }

        return view('log.edit', [
            'aktivitas' => $aktivitas,
            'daftarSesi' => SesiLatihan::getMilikPengguna($request->user()->id),
            'idSesiDenganCatatan' => CatatanAktivitas::query()
                ->where('pengguna_id', $request->user()->id)
                ->whereNotNull('sesi_id')
                ->pluck('sesi_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
        ]);
    }

    /**
     * Perbarui catatan milik pengguna tanpa mengubah metode atau kepemilikannya.
     */
    public function update(UpdateActivityRequest $request, int $id_aktivitas): RedirectResponse
    {
        $aktivitas = CatatanAktivitas::getByIdMilikPengguna($id_aktivitas, $request->user()->id);

        if ($aktivitas === null) {
            abort(404);
        }

        $aktivitas->sesi_id = $request->validated('sesi_id') !== null
            ? (int) $request->validated('sesi_id')
            : null;
        $aktivitas->tanggal_aktivitas = $request->validated('tanggal_aktivitas');
        $aktivitas->jarak_km = $request->validated('jarak_km');
        $aktivitas->durasi_detik = $request->durasiTotalDetik();
        $aktivitas->rpe = (int) $request->validated('rpe');

        try {
            if (! $aktivitas->save()) {
                throw new RuntimeException('Perubahan catatan aktivitas gagal disimpan.');
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('log.edit', ['id_aktivitas' => $id_aktivitas])
                ->withInput()
                ->withErrors([
                    'simpan' => 'Perubahan catatan aktivitas gagal disimpan. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);
        }

        return redirect()
            ->route('log.index')
            ->with('status', 'Catatan aktivitas berhasil diperbarui.');
    }

    /**
     * Hapus catatan milik pengguna tanpa menyentuh data sesi.
     */
    public function destroy(Request $request, int $id_aktivitas): RedirectResponse
    {
        $aktivitas = CatatanAktivitas::getByIdMilikPengguna($id_aktivitas, $request->user()->id);

        if ($aktivitas === null) {
            abort(404);
        }

        try {
            if (! $aktivitas->delete()) {
                throw new RuntimeException('Penghapusan catatan aktivitas gagal.');
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('log.index')
                ->withErrors([
                    'hapus' => 'Catatan aktivitas gagal dihapus. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);
        }

        return redirect()
            ->route('log.index')
            ->with('status', 'Catatan aktivitas berhasil dihapus.');
    }

    /**
     * Tandai sesi milik pengguna sebagai terlewat atau diubah.
     */
    public function updateSessionStatus(UpdateSessionStatusRequest $request, int $id_sesi): RedirectResponse
    {
        $sesi = SesiLatihan::query()
            ->whereKey($id_sesi)
            ->milikPengguna($request->user()->id)
            ->first();

        if ($sesi === null) {
            abort(404);
        }

        $status = $request->validated('status_sesi');

        if (! $sesi->perbaruiStatus($status)) {
            return redirect()
                ->route('log.index')
                ->withErrors([
                    'status_sesi' => 'Status sesi gagal diperbarui. Status sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);
        }

        return redirect()
            ->route('log.index')
            ->with('status', 'Status sesi latihan berhasil ditandai sebagai '.$status.'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataHalamanLog(Request $request): array
    {
        $idPengguna = $request->user()->id;
        $catatanAktivitas = CatatanAktivitas::getByPengguna($idPengguna);

        return [
            'catatanAktivitas' => $catatanAktivitas,
            'daftarSesi' => SesiLatihan::getMilikPengguna($idPengguna),
            'idSesiDenganCatatan' => $catatanAktivitas
                ->pluck('sesi_id')
                ->filter(fn (mixed $id): bool => $id !== null)
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
            'sesiTerkait' => null,
            'pesanSesi' => null,
        ];
    }

    private function simpanAktivitas(CatatanAktivitas $aktivitas, string $pesanSukses): RedirectResponse
    {
        try {
            if (! $aktivitas->save()) {
                throw new RuntimeException('Catatan aktivitas gagal disimpan.');
            }
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('log.index')
                ->withInput()
                ->withErrors([
                    'simpan' => 'Catatan aktivitas gagal disimpan. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);
        }

        $parameter = $aktivitas->sesi_id !== null
            ? ['sesi' => $aktivitas->sesi_id]
            : [];

        return redirect()
            ->route('log.index', $parameter)
            ->with('status', $pesanSukses);
    }
}
