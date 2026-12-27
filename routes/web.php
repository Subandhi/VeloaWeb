<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\VeloaGapController;
use Illuminate\Support\Facades\Route;

// Landing page publik; dapat diakses tanpa login.
Route::get('/', fn () => view('landing'))->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Veloa Goal (VLO-002) — Target Saya.
    Route::get('target-saya', [GoalController::class, 'index'])->name('goal.index');
    Route::post('target-saya', [GoalController::class, 'store'])->name('goal.store');

    // Veloa Gap (VLO-003) — Jarak ke Target.
    Route::get('jarak-ke-target', [VeloaGapController::class, 'index'])->name('gap.index');
    Route::post('jarak-ke-target/asesmen-ulang', [VeloaGapController::class, 'update'])->name('gap.reassess');

    // Veloa Journey (VLO-004) — Perjalanan Latihan.
    Route::get('perjalanan-latihan', [JourneyController::class, 'index'])->name('journey.index');
    Route::get('perjalanan-latihan/{id_rencana}/filter', [JourneyController::class, 'filterFaseMinggu'])
        ->whereNumber('id_rencana')
        ->name('journey.filter');
    Route::get('perjalanan-latihan/{id_rencana}/kalender', [JourneyController::class, 'calendar'])
        ->whereNumber('id_rencana')
        ->name('journey.calendar');
    Route::get('perjalanan-latihan/sesi/{id_sesi}/ubah', [JourneyController::class, 'editSchedule'])
        ->whereNumber('id_sesi')
        ->name('journey.edit');
    Route::post('perjalanan-latihan/{id_rencana}/sesi/{id_sesi}/periksa', [JourneyController::class, 'checkSchedule'])
        ->whereNumber(['id_rencana', 'id_sesi'])
        ->name('journey.check');
    Route::post('perjalanan-latihan/{id_rencana}/sesi/{id_sesi}/konfirmasi', [JourneyController::class, 'confirmSchedule'])
        ->whereNumber(['id_rencana', 'id_sesi'])
        ->name('journey.confirm');

    // Veloa Today (VLO-005) — Latihan Hari Ini.
    Route::get('latihan-hari-ini', [TodayController::class, 'index'])->name('today.index');
    Route::get('latihan-hari-ini/sesi/{id_sesi}', [TodayController::class, 'show'])->name('today.show');

    // Veloa Log (VLO-006) — Catat Aktivitas.
    Route::get('catat-aktivitas', [LogController::class, 'index'])->name('log.index');
    Route::post('catat-aktivitas', [LogController::class, 'storeManual'])->name('log.store');
    Route::post('catat-aktivitas/record', [LogController::class, 'storeRecord'])->name('log.store-record');
    Route::get('catat-aktivitas/{id_aktivitas}/ubah', [LogController::class, 'edit'])
        ->whereNumber('id_aktivitas')
        ->name('log.edit');
    Route::put('catat-aktivitas/{id_aktivitas}', [LogController::class, 'update'])
        ->whereNumber('id_aktivitas')
        ->name('log.update');
    Route::delete('catat-aktivitas/{id_aktivitas}', [LogController::class, 'destroy'])
        ->whereNumber('id_aktivitas')
        ->name('log.destroy');
    Route::patch('catat-aktivitas/sesi/{id_sesi}/status', [LogController::class, 'updateSessionStatus'])
        ->whereNumber('id_sesi')
        ->name('log.session-status');
});
