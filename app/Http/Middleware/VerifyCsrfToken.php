<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

/**
 * VerifyCsrfToken Middleware
 *
 * PERBAIKAN KEAMANAN KRITIS:
 * Menghapus semua pengecualian CSRF yang tidak perlu.
 * Semua route POST/PUT/DELETE di web.php sekarang wajib melewati validasi CSRF token.
 *
 * Rute yang sebelumnya dikecualikan (seperti /login, pegawai/surat/*, dll.)
 * sudah menggunakan @csrf pada form Blade mereka, sehingga tidak perlu dikecualikan.
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     * Dikosongkan — semua route wajib terproteksi CSRF.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Jangan tambahkan apapun di sini kecuali webhook eksternal yang menggunakan signature verification sendiri
    ];
}
