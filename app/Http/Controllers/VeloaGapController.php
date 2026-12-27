<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReassessmentRequest;
use App\Models\AsesmenPengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VeloaGapController extends Controller
{
    /**
     * Tampilkan halaman Jarak ke Target (VLO-003).
     *
     * Mengambil data asesmen_pengguna dan target_latihan milik pengguna yang
     * sedang masuk. Jika salah satu atau keduanya belum tersedia, tampilan
     * mengarahkan pengguna untuk melengkapi data tersebut.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $asesmen = $user->asesmenPengguna;
        $target = $user->targetLatihan;
        $modeAsesmenUlang = $request->boolean('asesmen_ulang');

        $estimasi = null;
        if ($asesmen !== null && $target !== null) {
            $hariTersisa = $target->hariMenujuPerlombaan();
            $estimasi = [
                'hari_tersisa' => $hariTersisa,
                'minggu_tersisa' => $hariTersisa > 0 ? (int) floor($hariTersisa / 7) : 0,
                'sisa_hari_minggu' => $hariTersisa > 0 ? $hariTersisa % 7 : 0,
                'sudah_lewat' => $target->sudahLewat(),
            ];
        }

        return view('gap.index', [
            'asesmen' => $asesmen,
            'target' => $target,
            'estimasi' => $estimasi,
            'modeAsesmenUlang' => $modeAsesmenUlang,
        ]);
    }

    /**
     * Simpan atau perbarui data asesmen pengguna (Asesmen Ulang).
     *
     * Memperbarui baris yang sama pada `asesmen_pengguna` berdasarkan
     * `pengguna_id` dari sesi autentikasi.
     */
    public function update(ReassessmentRequest $request): RedirectResponse
    {
        $user = $request->user();

        AsesmenPengguna::updateOrCreate(
            ['pengguna_id' => $user->id],
            [
                'pengalaman' => $request->validated('pengalaman'),
                'riwayat_latihan' => $request->validated('riwayat_latihan'),
                'ketersediaan_waktu' => $request->validated('ketersediaan_waktu'),
                'tanggal_asesmen' => now(),
            ],
        );

        return redirect()
            ->route('gap.index')
            ->with('status', 'Profil kemampuan berhasil diperbarui.');
    }
}
