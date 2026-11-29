<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VoiceQueryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Voice Command: hanya role director & hr_hod yang berhak memanggil
    // laporan hambatan via suara (sesuai README: ditujukan untuk pimpinan/HR).
    Route::post('/voice-query', [VoiceQueryController::class, 'store'])
        ->middleware('role:director,hr_hod')
        ->name('voice-query.store');
});
