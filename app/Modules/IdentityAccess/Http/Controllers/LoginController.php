<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Services\TwoFactorService;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(private AuditLogger $audit, private TwoFactorService $twoFactor)
    {
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = Str::lower(trim($data['login']));
        $key = 'login:'.$login.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            $this->audit->record('auth.login_throttled', 'identity_access', [
                'actor' => null,
                'after' => ['login' => $login],
            ]);

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Akun tidak aktif tidak boleh login (Spesifikasi 3.4). Pesan error sengaja
        // dibuat sama agar orang luar tidak bisa menebak akun mana yang ada.
        $credentials = [
            $field => $login,
            'password' => $data['password'],
            'status' => 'active',
        ];

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            $this->audit->record('auth.login_failed', 'identity_access', [
                'actor' => null,
                'after' => ['login' => $login],
            ]);

            throw ValidationException::withMessages([
                'login' => 'Username/email atau password salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('two_factor_verified');

        $user = $request->user();

        // Role/akun yang wajib 2FA: login baru dianggap selesai setelah kode OTP benar.
        if ($this->twoFactor->isRequiredFor($user)) {
            if (! $this->twoFactor->issue($user, $request->ip())) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'login' => 'Akun ini belum memiliki email untuk kode verifikasi. Hubungi Super Admin.',
                ]);
            }

            $this->audit->record('auth.two_factor_issued', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
            ]);

            return redirect()->route('two-factor.show');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->record('auth.login', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        $this->audit->record('auth.logout', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user?->id,
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
