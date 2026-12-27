<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Halaman utama setelah masuk.
     *
     * Masih berupa titik masuk sementara: Veloa Goal, Gap, Journey, Today,
     * dan Log berada di luar lingkup pekerjaan Landing/Login/Register.
     */
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'user' => $request->user(),
        ]);
    }
}
