<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReassessmentRequest;
use App\Models\AsesmenPengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    /**
     * Tampilkan formulir asesmen awal Veloa Start.
     *
     * Nilai asesmen yang sudah tersimpan di `asesmen_pengguna` dipakai
     * sebagai isian awal agar sumber datanya sama dengan Veloa Gap dan
     * Veloa Journey.
     */
    public function show(Request $request): View
    {
        return view('onboarding.show', [
            'asesmen' => $request->user()->asesmenPengguna,
        ]);
    }

    /**
     * Simpan asesmen awal pengguna ke `asesmen_pengguna`.
     *
     * Satu pengguna hanya memiliki satu baris asesmen aktif, sehingga
     * pengiriman ulang memperbarui baris yang sama.
     */
    public function store(ReassessmentRequest $request): RedirectResponse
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
            ->route('dashboard')
            ->with('status', 'Asesmen kemampuan berhasil disimpan.');
    }
}
