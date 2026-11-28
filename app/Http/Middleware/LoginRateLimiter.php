<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * LoginRateLimiter Middleware
 *
 * Mencegah serangan Brute Force pada form login dengan membatasi
 * jumlah percobaan login yang gagal dari satu IP address / email.
 */
class LoginRateLimiter
{
    // Maksimum percobaan gagal yang diizinkan
    private const MAX_ATTEMPTS = 5;

    // Durasi lockout dalam detik (10 menit)
    private const DECAY_SECONDS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        // Hanya berlaku pada metode POST ke endpoint login
        if ($request->isMethod('POST') && $request->is('login')) {
            $key = $this->resolveKey($request);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $seconds = RateLimiter::availableIn($key);
                $minutes = ceil($seconds / 60);

                return back()->withErrors([
                    'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.",
                ])->withInput($request->except('password'));
            }

            $response = $next($request);

            // Jika login gagal (redirect balik dengan errors), tambah hitungan percobaan
            if ($response->isRedirect() && session()->has('errors')) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            } else {
                // Login berhasil — reset hitungan
                RateLimiter::clear($key);
            }

            return $response;
        }

        return $next($request);
    }

    /**
     * Buat kunci unik berdasarkan kombinasi email + IP address
     * sehingga pembatasan berlaku per kombinasi, bukan hanya per IP.
     */
    private function resolveKey(Request $request): string
    {
        $email = strtolower((string) $request->input('email', ''));
        $ip    = $request->ip();

        return 'login_attempt_' . sha1($email . '|' . $ip);
    }
}
