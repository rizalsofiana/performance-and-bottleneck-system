<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BlockerRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\MitigationController;
use App\Http\Controllers\SlaReportController;
use App\Http\Controllers\TaskController;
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

    // Manajemen Tugas (CRUD Tasks):
    // Semua role yang login bisa melihat daftar tugas sesuai scope RBAC & mengubah status tugas miliknya.
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');

    // Pengajuan Blocker & Proteksi SLA (semua role bisa melihat sesuai scope & staff dapat mengajukan)
    Route::get('/blockers', [BlockerRequestController::class, 'index'])->name('blockers.index');
    Route::post('/blockers', [BlockerRequestController::class, 'store'])->name('blockers.store');
    Route::get('/blockers/{blockerRequest}/evidence', [BlockerRequestController::class, 'downloadEvidence'])->name('blockers.evidence');

    // Tambah, edit, dan hapus tugas & kelola data karyawan hanya untuk director & hr_hod.
    Route::middleware('role:director,hr_hod')->group(function () {
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::patch('/employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle-status');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        // Pusat Mitigasi & Reassign PIC (director & hr_hod)
        Route::get('/mitigation', [MitigationController::class, 'index'])->name('mitigation.index');
        Route::post('/mitigation/tasks/{task}/reassign', [MitigationController::class, 'reassign'])->name('mitigation.reassign');

        // Verifikasi Pengajuan Blocker (director & hr_hod)
        Route::post('/blockers/{blockerRequest}/review', [BlockerRequestController::class, 'review'])->name('blockers.review');

        // Laporan Kepatuhan SLA & Audit Trail (director & hr_hod)
        Route::get('/reports/sla', [SlaReportController::class, 'index'])->name('reports.sla');
        Route::get('/reports/sla/export-csv', [SlaReportController::class, 'exportCsv'])->name('reports.sla.export-csv');
        Route::get('/audit-trail', [SlaReportController::class, 'auditTrail'])->name('audit-trail.index');
    });

    // Otorisasi Eskalasi (Resolve Bottleneck) khusus Direktur (Level 1)
    Route::post('/mitigation/tasks/{task}/resolve', [MitigationController::class, 'resolve'])
        ->middleware('role:director')
        ->name('mitigation.resolve');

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
