<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Modules\IdentityAccess\Rules\NotCommonPassword;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController
{
    public function edit(Request $request): View
    {
        return view('auth.change-password', [
            'forced' => (bool) $request->user()->must_change_password,
        ]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(10)->letters()->numbers(),
                new NotCommonPassword($user->username, $user->email),
                function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                    if (strcasecmp((string) $value, (string) $user->username) === 0) {
                        $fail('Password tidak boleh sama dengan username.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user->password = $data['password']; // di-hash otomatis oleh cast 'hashed'
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();

        // Akhiri sesi login lain milik akun ini; sesi yang sedang dipakai tetap berjalan.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $audit->record('auth.password_changed', 'identity_access', [
            'entity_type' => 'user',
            'entity_id' => $user->id,
        ]);

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
