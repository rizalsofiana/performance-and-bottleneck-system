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

// Route::get('/login', function () {
//     return view('auth.login');
// })->name('login');

// // TODO: ganti dengan AuthController::login (Sanctum/session) setelah modul
// // autentikasi backend dibangun. Untuk saat ini hanya placeholder agar form
// // (murni HTML, tanpa JavaScript) bisa di-submit dan diarahkan ke dashboard.
// Route::post('/login', function () {
//     return redirect()->route('dashboard');
// });

// // TODO: ganti dengan halaman dashboard SmartHRIS yang sesungguhnya
// // setelah modul dashboard dikonversi ke Blade (saat ini masih placeholder
// // agar redirect setelah login tidak mengarah ke halaman 404).
// Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
