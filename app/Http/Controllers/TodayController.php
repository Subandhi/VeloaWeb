<?php

namespace App\Http\Controllers;

use App\Models\SesiLatihan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TodayController extends Controller
{
    /**
     * Tampilkan sesi latihan yang dijadwalkan pada hari berjalan (VLO-005).
     */
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $hariIni = now();

        return view('today.index', [
            'tanggalHariIni' => $hariIni,
            'daftarSesi' => SesiLatihan::getByTanggalMilikPengguna($hariIni->toDateString(), $pengguna->id),
        ]);
    }

    /**
     * Tampilkan detail satu sesi latihan milik pengguna untuk hari ini.
     */
    public function show(Request $request, string $id_sesi): View|Response
    {
        $pengguna = $request->user();
        $idSesi = ctype_digit($id_sesi) ? (int) $id_sesi : 0;
        $sesi = $idSesi > 0 ? SesiLatihan::getById($idSesi) : null;

        if ($sesi === null) {
            return view('today.show', [
                'sesi' => null,
                'judulDetail' => 'Sesi latihan tidak ditemukan',
                'pesanDetail' => 'Sesi latihan yang kamu cari tidak ditemukan atau sudah tidak tersedia.',
            ]);
        }

        if (! $sesi->dimilikiOleh($pengguna->id)) {
            return response()->view('today.show', [
                'sesi' => null,
                'judulDetail' => 'Akses sesi ditolak',
                'pesanDetail' => 'Kamu tidak memiliki akses ke sesi latihan ini.',
            ], 403);
        }

        if ($sesi->tanggal_sesi->toDateString() !== now()->toDateString()) {
            return view('today.show', [
                'sesi' => null,
                'judulDetail' => 'Sesi latihan bukan untuk hari ini',
                'pesanDetail' => 'Sesi latihan ini tidak dijadwalkan pada hari ini. Kembali ke Latihan Hari Ini untuk melihat sesi yang tersedia.',
            ]);
        }

        return view('today.show', [
            'sesi' => $sesi,
            'judulDetail' => null,
            'pesanDetail' => null,
        ]);
    }
}
