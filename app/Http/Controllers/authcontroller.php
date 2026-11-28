<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;

/**
 * AuthController
 *
 * PERBAIKAN KEAMANAN:
 * 1. Rate Limiting brute force pada login (5 percobaan / 10 menit per email+IP)
 * 2. Regenerasi session ID setelah login sukses (mencegah Session Fixation)
 * 3. Penghancuran session saat logout (mencegah session reuse)
 * 4. Reset password menggunakan Hash::check yang aman
 * 5. Pesan error login yang generik (tidak membocorkan apakah email/password yang salah)
 */
class AuthController extends Controller
{
    // Maks percobaan login gagal sebelum lockout
    private const MAX_LOGIN_ATTEMPTS = 5;
    // Durasi lockout (detik): 10 menit
    private const LOCKOUT_SECONDS = 600;

    public function login()
    {
        if (auth()->check()) {
            return redirect('/' . auth()->user()->role . '/dashboard');
        }

        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        // 1. Validasi format input terlebih dahulu
        $request->validate([
            'email'    => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        // 2. Cek Rate Limiting — satu kunci per kombinasi email+IP
        $rateLimitKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $minutes = ceil($seconds / 60);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.",
            ])->withInput($request->except('password'));
        }

        // 3. Percobaan autentikasi
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, false)) {
            // 4. Regenerasi session ID setelah login (mencegah Session Fixation Attack)
            $request->session()->regenerate();

            // 5. Reset rate limiter setelah login berhasil
            RateLimiter::clear($rateLimitKey);

            $role = Auth::user()->role;
            return redirect("/{$role}/dashboard");
        }

        // 6. Login gagal — catat percobaan dan kembalikan error GENERIK
        // (tidak membocorkan apakah email atau password yang salah)
        RateLimiter::hit($rateLimitKey, self::LOCKOUT_SECONDS);

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai.',
        ])->withInput($request->except('password'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // 7. Invalidasi seluruh session dan regenerasi token CSRF
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    public function showResetPasswordForm()
    {
        // Jika sudah login, tidak perlu reset password
        if (auth()->check()) {
            return redirect('/' . auth()->user()->role . '/dashboard');
        }
        return view('auth.reset-password');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'                 => ['required', 'email', 'max:255'],
            'old_password'          => ['required', 'string'],
            'new_password'          => ['required', 'string', 'confirmed', 'min:8', 'max:255'],
            'new_password_confirmation' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

        // Gunakan pesan error generik — tidak membocorkan keberadaan akun
        if (!$user || !Hash::check($request->old_password, $user->password)) {
            return back()->withErrors([
                'old_password' => 'Email atau password lama tidak sesuai.',
            ])->withInput($request->except('old_password', 'new_password', 'new_password_confirmation'));
        }

        // Pastikan password baru berbeda dari password lama
        if (Hash::check($request->new_password, $user->password)) {
            return back()->withErrors([
                'new_password' => 'Password baru tidak boleh sama dengan password lama.',
            ])->withInput($request->except('old_password', 'new_password', 'new_password_confirmation'));
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru Anda.');
    }

    /**
     * Buat kunci throttle unik per kombinasi email + IP address
     */
    private function throttleKey(Request $request): string
    {
        return 'login_' . sha1(strtolower($request->input('email', '')) . '|' . $request->ip());
    }
}
