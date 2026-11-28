<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pegawai\SuratController;

/*
|==========================================================================
| API ROUTES — PERBAIKAN KEAMANAN
|==========================================================================
|
| SEBELUM: Route PUT /api/pegawai/surat/{id} tidak memiliki autentikasi
|          sama sekali — siapa pun bisa memanggil dan mengubah data surat!
|
| SESUDAH: Semua route API dilindungi dengan auth:sanctum
|          + rate limiting ketat (60 request/menit per token)
|
*/

// Endpoint autentikasi user (Sanctum)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Semua route API surat wajib menggunakan Sanctum token
// Rate limit: 60 request/menit untuk mencegah penyalahgunaan
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::put('/pegawai/surat/{id}', [SuratController::class, 'updateApi'])
        ->whereNumber('id');
});
