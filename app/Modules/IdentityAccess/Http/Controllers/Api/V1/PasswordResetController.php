<?php

namespace App\Modules\IdentityAccess\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use App\Models\User;
use App\Modules\IdentityAccess\Rules\NotCommonPassword;
use App\Modules\IdentityAccess\Services\PasswordResetCodeService;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Lupa password dari aplikasi: email -> kode 6 digit dari email -> password baru. */
class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetCodeService $codes, private AuditLogger $audit)
    {
    }

    /** Minta kode. Jawaban selalu sama agar email terdaftar tidak bisa ditebak. */
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $user = $this->activeUser($data['email']);
        if ($user && $this->codes->issue($user, $request->ip())) {
            $this->audit->record('auth.password_reset_code_issued', 'identity_access', [
                'actor' => $user, 'entity_type' => 'user', 'entity_id' => $user->id, 'after' => ['channel' => 'api'],
            ]);
        }

        return ApiResponse::ok(['cooldown' => PasswordResetCodeService::RESEND_SECONDS],
            'Jika email terdaftar dan akunnya aktif, kode reset sudah dikirim.');
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->activeUser($data['email']);
        [$result, $token] = $user ? $this->codes->verify($user, $data['code']) : ['invalid', null];

        if ($result !== 'ok') {
            if ($user) {
                $this->audit->record('auth.password_reset_code_failed', 'identity_access', [
                    'actor' => $user, 'entity_type' => 'user', 'entity_id' => $user->id, 'after' => ['result' => $result],
                ]);
            }

            return ApiResponse::error(match ($result) {
                'locked' => 'Terlalu banyak kode salah. Minta kode baru.',
                'expired' => 'Kode sudah kedaluwarsa atau tidak ada. Minta kode baru.',
                default => 'Kode salah.',
            }, 422, 'reset_code_'.$result);
        }

        return ApiResponse::ok(['reset_token' => $token], 'Kode benar. Silakan buat password baru.');
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reset_token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers(), new NotCommonPassword()],
        ], [
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 10 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
        ]);

        $user = $this->activeUser($data['email']);
        if (! $user || ! $this->codes->consumeToken($user, $data['reset_token'])) {
            return ApiResponse::error('Sesi reset tidak valid atau sudah habis. Ulangi dari awal.', 422, 'reset_token_invalid');
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        // Semua login lama (aplikasi dan web) dicabut.
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->audit->record('auth.password_reset', 'identity_access', [
            'actor' => $user, 'entity_type' => 'user', 'entity_id' => $user->id, 'after' => ['channel' => 'api'],
        ]);

        return ApiResponse::ok(null, 'Password berhasil diubah. Silakan masuk.');
    }

    private function activeUser(string $email): ?User
    {
        $user = User::where('email', Str::lower(trim($email)))->first();

        return $user && $user->isActive() ? $user : null;
    }
}
