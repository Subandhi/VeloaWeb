<?php

namespace App\Http\Controllers;

use App\Http\Requests\GoalRequest;
use App\Models\TargetLatihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoalController extends Controller
{
    /**
     * Tampilkan halaman Target Saya.
     *
     * Bila pengguna sudah memiliki target, halaman menampilkan ringkasan
     * beserta hitung mundur. Tombol "Ubah Target" membuka formulir yang
     * sudah terisi nilai tersimpan (?ubah=1).
     */
    public function index(Request $request): View
    {
        $target = $request->user()->targetLatihan;
        $modeUbah = $request->boolean('ubah') && $target !== null;

        return view('goal.index', [
            'target' => $target,
            'modeUbah' => $modeUbah,
            'olahragaOptions' => GoalRequest::OLAHRAGA,
        ]);
    }

    /**
     * Simpan target baru atau perbarui target yang sudah ada.
     *
     * Satu pengguna hanya memiliki satu target (UNIQUE pengguna_id), jadi
     * penyimpanan kedua dan seterusnya memperbarui baris yang sama dan
     * tidak membuat riwayat target baru.
     */
    public function store(GoalRequest $request): RedirectResponse
    {
        $pengguna = $request->user();

        $target = TargetLatihan::updateOrCreate(
            ['pengguna_id' => $pengguna->id],
            [
                'olahraga' => $request->validated('olahraga'),
                'jarak_target_km' => $request->validated('jarak_target_km'),
                'tanggal_perlombaan' => $request->validated('tanggal_perlombaan'),
                'target_waktu' => $request->targetWaktu(),
            ],
        );

        $pesan = $target->wasRecentlyCreated
            ? 'Target latihan berhasil disimpan.'
            : 'Target latihan berhasil diperbarui.';

        return redirect()
            ->route('goal.index')
            ->with('status', $pesan);
    }
}
