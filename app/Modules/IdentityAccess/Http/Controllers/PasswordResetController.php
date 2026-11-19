<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\IdentityAccess\Rules\NotCommonPassword;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Reset password lewat tautan email (Spesifikasi 3.5). Tautan sekali pakai,
 * berlaku 60 menit (config auth.passwords.users.expire), dibatasi throttle.
 */
class PasswordResetController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        // Hanya akun aktif yang bisa reset. Hasil sengaja tidak dibedakan agar
        // orang luar tidak bisa menebak email mana yang terdaftar.
        Password::sendResetLink(['email' => Str::lower($data['email']), 'status' => 'active']);

        $this->audit->record('auth.password_reset_requested', 'identity_access', [
            'actor' => null,
        ]);

        return back()->with('status', 'Jika email terdaftar dan akunnya aktif, tautan reset password sudah dikirim.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers(), new NotCommonPassword()],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 10 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
        ]);

        $resetUserId = null;

        $status = Password::reset(
            [
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
                'status' => 'active',
            ],
            function (User $user, string $password) use (&$resetUserId) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                // Semua sesi lama pengguna ini dicabut.
                DB::table('sessions')->where('user_id', $user->id)->delete();

                $resetUserId = $user->id;
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            ]);
        }

        $user = User::find($resetUserId);

        $this->audit->record('auth.password_reset', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $resetUserId,
        ]);

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk.');
    }
}
