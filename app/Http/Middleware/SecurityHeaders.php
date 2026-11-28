<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders Middleware
 *
 * Menyisipkan HTTP Security Headers standar industri pada setiap respons
 * untuk mencegah serangan XSS, Clickjacking, MIME Sniffing, dan lainnya.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Content Security Policy — hanya izinkan sumber yang dipercaya
        // Catatan: 'unsafe-eval' diperlukan oleh Alpine.js 3.x (evaluasi ekspresi x-data/x-show/@click)
        // dan Tailwind CSS Play CDN.
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
            "style-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
            "img-src 'self' data: blob: https://ui-avatars.com; " .
            "font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com; " .
            "connect-src 'self'; " .
            "frame-ancestors 'none'; " .
            "form-action 'self'; " .
            "object-src 'none'; " .
            "base-uri 'self';"
        );

        // Mencegah clickjacking — halaman tidak boleh di-embed sebagai iframe
        $response->headers->set('X-Frame-Options', 'DENY');

        // Mencegah browser menebak (sniff) tipe konten
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Memaksa HTTPS selama 1 tahun (aktifkan setelah SSL terpasang)
        // Uncomment baris berikut ketika sudah menggunakan HTTPS di production:
        // $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        // Menghapus informasi referrer saat berpindah ke situs lain
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Menonaktifkan akses ke sensor/fitur browser yang tidak diperlukan
        $response->headers->set(
            'Permissions-Policy',
            'geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=()'
        );

        // Menghapus header X-Powered-By agar tidak membocorkan tech stack
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // Mencegah caching halaman sensitif di browser
        if ($request->is('admin/*') || $request->is('pegawai/*') || $request->is('pimpinan/*') || $request->is('profile*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
