<?php

use App\Http\Controllers\Admin\SuratController as AdminSuratController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Pegawai\PegawaiDashboardController;
use App\Http\Controllers\Pegawai\SuratController as PegawaiSuratController;
use App\Http\Controllers\Pimpinan\SuratController as PimpinanSuratController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|==========================================================================
| PERBAIKAN KEAMANAN ROUTE:
| 1. Throttle ketat pada endpoint login (5 request/menit per IP)
| 2. TrustHosts aktif — hapus komentar di Kernel.php
| 3. Route storage hanya untuk file yang ada, tidak bisa path traversal
| 4. Semua route mutasi (POST/PUT/DELETE) dilindungi CSRF via middleware
|==========================================================================
*/

// ===============================================================
// ROOT — langsung ke login
// ===============================================================
Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/'.auth()->user()->role.'/dashboard');
    }

    return redirect()->route('login');
});

Route::get('/home', function () {
    if (auth()->check()) {
        return redirect('/'.auth()->user()->role.'/dashboard');
    }

    return redirect()->route('login');
})->name('home');

// ===============================================================
// AUTENTIKASI — PUBLIK (tamu saja)
// ===============================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');

    // Throttle login: maks 5 percobaan per menit per IP address
    Route::post('/login', [AuthController::class, 'authenticate'])
        ->middleware('throttle:5,1')
        ->name('login.process');
});

// Logout dan reset password
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Reset password — throttle moderat (10 request/menit)
Route::get('/reset-password', [AuthController::class, 'showResetPasswordForm'])
    ->name('reset.password.form');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:10,1')
    ->name('reset.password');

// ===============================================================
// ADMIN — Hanya akun dengan role admin
// ===============================================================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [UserController::class, 'dashboard'])->name('dashboard');
        Route::match(['delete', 'post'], '/users/bulk-destroy', [UserController::class, 'bulkDestroy'])
            ->name('users.bulk-destroy');
        Route::resource('/users', UserController::class);
        Route::get('/laporan-surat', [UserController::class, 'laporan'])->name('laporan');

        // Surat Masuk dari Instansi Luar
        Route::get('/surat/masuk', [AdminSuratController::class, 'suratMasuk'])->name('surat.masuk');
        Route::post('/surat/masuk', [AdminSuratController::class, 'storeSuratMasuk'])->name('surat.masuk.store');
        Route::get('/surat/masuk/{id}', [AdminSuratController::class, 'lihatSuratMasuk'])
            ->whereNumber('id')
            ->name('surat.masuk.lihat');
        Route::post('/surat/masuk/{id}/kirim', [AdminSuratController::class, 'kirimSuratMasuk'])
            ->whereNumber('id')
            ->name('surat.masuk.kirim');
        Route::match(['delete', 'post'], '/surat/masuk/bulk-destroy', [AdminSuratController::class, 'bulkDestroySuratMasuk'])
            ->name('surat.masuk.bulk-destroy');
        Route::match(['delete', 'post'], '/surat/masuk/{id}', [AdminSuratController::class, 'destroySuratMasuk'])
            ->whereNumber('id')
            ->name('surat.masuk.destroy');

        // Laporan & Surat dari Pimpinan
        Route::get('/surat-dari-pimpinan', [AdminSuratController::class, 'index'])->name('surat.dari-pimpinan');
        Route::get('/surat-dari-pimpinan/{id}', [AdminSuratController::class, 'lihat'])
            ->whereNumber('id')
            ->name('surat.dari-pimpinan.lihat');
        Route::match(['delete', 'post'], '/surat/bulk-destroy', [AdminSuratController::class, 'bulkDestroySurat'])
            ->name('surat.bulk-destroy');
        Route::match(['delete', 'post'], '/surat/{id}', [AdminSuratController::class, 'destroySurat'])
            ->whereNumber('id')
            ->name('surat.destroy');
        Route::post('/surat/{id}/generate-nomor', [AdminSuratController::class, 'generateNomor'])
            ->whereNumber('id')
            ->name('surat.generate-nomor');
        Route::get('/surat/{surat}/download', [AdminSuratController::class, 'download'])
            ->name('surat.download');
    });

// ===============================================================
// PEGAWAI — Hanya akun dengan role pegawai
// ===============================================================
Route::middleware(['auth', 'role:pegawai'])
    ->prefix('pegawai')
    ->name('pegawai.')
    ->group(function () {

        Route::get('/dashboard', [PegawaiDashboardController::class, 'index'])->name('dashboard');
        Route::get('/status-surat', [PegawaiSuratController::class, 'statusSurat'])->name('surat.status');
        Route::get('/surat', [PegawaiSuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/create', [PegawaiSuratController::class, 'create'])->name('surat.create');
        Route::post('/surat', [PegawaiSuratController::class, 'store'])->name('surat.store');
        Route::post('/surat/ajukan', [PegawaiSuratController::class, 'ajukan'])->name('surat.ajukan');
        Route::post('/surat/upload-pdf', [PegawaiSuratController::class, 'uploadPdf'])->name('surat.upload-pdf');
        Route::match(['delete', 'post'], '/surat/bulk-delete', [PegawaiSuratController::class, 'bulkDelete'])
            ->name('surat.bulk-delete');
        Route::get('/surat/{id}/preview', [PegawaiSuratController::class, 'preview'])
            ->whereNumber('id')
            ->name('surat.preview');
        Route::get('/surat/{id}/download', [PegawaiSuratController::class, 'download'])
            ->whereNumber('id')
            ->name('surat.download');
        Route::get('/surat/{id}/edit', [PegawaiSuratController::class, 'edit'])
            ->whereNumber('id')
            ->name('surat.edit');
        Route::put('/surat/{id}', [PegawaiSuratController::class, 'update'])
            ->whereNumber('id')
            ->name('surat.update');
        Route::match(['delete', 'post'], '/surat/{id}', [PegawaiSuratController::class, 'destroy'])
            ->whereNumber('id')
            ->name('surat.destroy');
    });

// ===============================================================
// PIMPINAN — Hanya akun dengan role pimpinan
// ===============================================================
Route::middleware(['auth', 'role:pimpinan'])
    ->prefix('pimpinan')
    ->name('pimpinan.')
    ->group(function () {

        Route::get('/dashboard', [PimpinanSuratController::class, 'index'])->name('dashboard');

        // Approval surat
        Route::post('/surat/{id}/setujui', [PimpinanSuratController::class, 'setujui'])
            ->whereNumber('id')
            ->name('surat.setujui');
        Route::post('/surat/{id}/tolak', [PimpinanSuratController::class, 'tolak'])
            ->whereNumber('id')
            ->name('surat.tolak');

        // Surat balasan
        Route::get('/balasansurat', [PimpinanSuratController::class, 'balasanSurat'])->name('balasan');
        Route::post('/surat/balas', [PimpinanSuratController::class, 'simpanSuratBalasan'])->name('surat.balas.store');

        // Status & disposisi
        Route::get('/status-surat', [PimpinanSuratController::class, 'statusSuratBalasan'])->name('status-surat');
        Route::post('/surat/ajukan', [PimpinanSuratController::class, 'ajukan'])->name('surat.ajukan');
        Route::get('/disposisi', [PimpinanSuratController::class, 'disposisi'])->name('disposisi');

        // Manajemen surat
        Route::match(['delete', 'post'], '/surat/bulk-delete', [PimpinanSuratController::class, 'bulkDelete'])
            ->name('surat.bulk-delete');
        Route::get('/surat/{id}/preview', [PimpinanSuratController::class, 'preview'])
            ->whereNumber('id')
            ->name('surat.preview');
        Route::get('/surat/{surat}/edit', [PimpinanSuratController::class, 'edit'])->name('surat.edit');
        Route::put('/surat/{surat}', [PimpinanSuratController::class, 'update'])->name('surat.update');
        Route::match(['delete', 'post'], '/surat/{id}', [PimpinanSuratController::class, 'destroy'])
            ->whereNumber('id')
            ->name('surat.destroy');
        Route::get('/surat/{surat}/download', [PimpinanSuratController::class, 'download'])
            ->name('surat.download');

        // Surat Masuk Pimpinan
        Route::get('/surat-masuk', [PimpinanSuratController::class, 'suratMasuk'])->name('surat-masuk');
        Route::post('/surat-masuk/upload-pdf', [PimpinanSuratController::class, 'uploadPdf'])
            ->name('surat-masuk.upload-pdf');
        Route::match(['delete', 'post'], '/surat-masuk/bulk-delete', [PimpinanSuratController::class, 'bulkDeleteSuratMasuk'])
            ->name('surat-masuk.bulk-delete');
        Route::match(['delete', 'post'], '/surat-masuk/{id}', [PimpinanSuratController::class, 'destroySuratMasuk'])
            ->whereNumber('id')
            ->name('surat-masuk.destroy');
    });

// ===============================================================
// PROFIL — Semua role yang sudah login
// ===============================================================
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::match(['post', 'put'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// ===============================================================
// STORAGE FILE SERVE — Fallback untuk Windows/Laragon (symlink issues)
// PERBAIKAN: Tambahkan validasi path traversal untuk mencegah
// akses ke file di luar direktori storage/app/public
// ===============================================================
Route::get('/storage/{path}', function (string $path) {
    // Sanitasi: decode URL encoding dan normalisasi slash
    $path = ltrim(urldecode($path), '/');

    // Cegah Path Traversal Attack: tolak jika path mengandung "../" atau ".."
    if (str_contains($path, '..') || str_contains($path, "\0")) {
        abort(403, 'Akses path tidak valid.');
    }

    // Hanya izinkan karakter path yang aman
    if (! preg_match('/^[a-zA-Z0-9_\-\/\.\s]+$/', $path)) {
        abort(403, 'Karakter path tidak valid.');
    }

    $filePath = storage_path('app/public/'.$path);

    // Pastikan file fisik ada dan benar-benar di dalam direktori yang diizinkan
    $realPath = realpath($filePath);
    $allowedBase = realpath(storage_path('app/public'));

    if ($realPath === false || $allowedBase === false) {
        abort(404);
    }

    // Tolak jika path di luar direktori yang diizinkan (Path Traversal Protection)
    if (! str_starts_with($realPath, $allowedBase)) {
        abort(403, 'Akses ditolak.');
    }

    return response()->file($realPath);
})->where('path', '.+')->name('storage.serve');
