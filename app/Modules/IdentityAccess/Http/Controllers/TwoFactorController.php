<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Services\TwoFactorService;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor, private AuditLogger $audit)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($request->session()->get('two_factor_verified', false) || ! $this->twoFactor->isRequiredFor($user)) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor', ['email' => $this->twoFactor->maskedEmail($user)]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi terdiri dari 6 angka.',
        ]);

        $result = $this->twoFactor->verify($user, $data['code']);

        if ($result !== 'ok') {
            $this->audit->record('auth.two_factor_failed', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'after' => ['result' => $result],
            ]);

            $message = match ($result) {
                'locked' => 'Terlalu banyak kode salah. Minta kode baru.',
                'expired' => 'Kode sudah kedaluwarsa atau tidak ada. Minta kode baru.',
                default => 'Kode verifikasi salah.',
            };

            throw ValidationException::withMessages(['code' => $message]);
        }

        $request->session()->regenerate();
        $request->session()->put('two_factor_verified', true);

        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->record('auth.login', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['two_factor' => true],
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        $key = 'two-factor-resend:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'code' => "Tunggu {$seconds} detik sebelum meminta kode baru.",
            ]);
        }

        RateLimiter::hit($key, 60);

        if (! $this->twoFactor->issue($user, $request->ip())) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors([
                'login' => 'Akun ini belum memiliki email untuk kode verifikasi. Hubungi Super Admin.',
            ]);
        }

        $this->audit->record('auth.two_factor_issued', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['resend' => true],
        ]);

        return back()->with('status', 'Kode baru sudah dikirim.');
    }
}
