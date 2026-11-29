<?php

namespace App\Modules\IdentityAccess\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use App\Models\User;
use App\Modules\IdentityAccess\Rules\NotCommonPassword;
use App\Modules\IdentityAccess\Services\TwoFactorService;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /** Masa berlaku token penuh. Keputusan teknis default; nilai final TBD. */
    private const TOKEN_DAYS = 7;

    public function __construct(private AuditLogger $audit, private TwoFactorService $twoFactor)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $login = Str::lower(trim($data['login']));
        $key = 'api-login:'.$login.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            $this->audit->record('auth.login_throttled', 'identity_access', [
                'actor' => null,
                'after' => ['login' => $login, 'channel' => 'api'],
            ]);

            return ApiResponse::error("Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.", 429, 'too_many_attempts', null, ['Retry-After' => $seconds]);
        }

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $login)->first();

        // Pesan sama untuk semua kegagalan agar akun tidak bisa ditebak.
        if (! $user || ! $user->isActive() || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            $this->audit->record('auth.login_failed', 'identity_access', [
                'actor' => null,
                'after' => ['login' => $login, 'channel' => 'api'],
            ]);

            return ApiResponse::error('Username/email atau password salah, atau akun tidak aktif.', 401, 'invalid_credentials');
        }

        RateLimiter::clear($key);

        if ($this->twoFactor->isRequiredFor($user)) {
            if (! $this->twoFactor->issue($user, $request->ip())) {
                return ApiResponse::error('Akun ini belum memiliki email untuk kode verifikasi. Hubungi Super Admin.', 422, 'two_factor_unavailable');
            }

            $this->audit->record('auth.two_factor_issued', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'after' => ['channel' => 'api'],
            ]);

            // Token sementara: hanya boleh dipakai untuk verifikasi kode OTP.
            $token = $user->createToken($data['device_name'], ['two-factor'], now()->addMinutes(TwoFactorService::CODE_TTL_MINUTES));

            return ApiResponse::ok([
                'two_factor_required' => true,
                'token' => $token->plainTextToken,
                'email' => $this->twoFactor->maskedEmail($user),
            ], 'Kode verifikasi dikirim ke email.');
        }

        return $this->issueFullToken($user, $data['device_name']);
    }

    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->isTwoFactorToken($request)) {
            return ApiResponse::error('Token ini tidak dapat dipakai untuk verifikasi.', 403, 'forbidden');
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $result = $this->twoFactor->verify($user, $data['code']);

        if ($result !== 'ok') {
            $this->audit->record('auth.two_factor_failed', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'after' => ['result' => $result, 'channel' => 'api'],
            ]);

            $message = match ($result) {
                'locked' => 'Terlalu banyak kode salah. Minta kode baru.',
                'expired' => 'Kode sudah kedaluwarsa atau tidak ada. Minta kode baru.',
                default => 'Kode verifikasi salah.',
            };

            return ApiResponse::error($message, 422, 'two_factor_'.$result);
        }

        $deviceName = $user->currentAccessToken()->name;
        $user->currentAccessToken()->delete();

        return $this->issueFullToken($user, $deviceName, true);
    }

    public function resendTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->isTwoFactorToken($request)) {
            return ApiResponse::error('Token ini tidak dapat dipakai untuk verifikasi.', 403, 'forbidden');
        }

        if (! $this->twoFactor->issue($user, $request->ip())) {
            return ApiResponse::error('Akun ini belum memiliki email untuk kode verifikasi.', 422, 'two_factor_unavailable');
        }

        $this->audit->record('auth.two_factor_issued', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['resend' => true, 'channel' => 'api'],
        ]);

        return ApiResponse::ok(null, 'Kode baru sudah dikirim.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing(['roles', 'primaryRole']);

        return ApiResponse::ok([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => $user->locale,
            'theme' => $user->theme,
            'must_change_password' => (bool) $user->must_change_password,
            'primary_role' => $user->primaryRole?->code,
            'roles' => $user->roles->pluck('code')->values(),
            'permissions' => $user->permissionCodes(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->audit->record('auth.logout', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['channel' => 'api'],
        ]);

        $user->currentAccessToken()->delete();

        return ApiResponse::ok(null, 'Berhasil keluar.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers(), new NotCommonPassword($user->username, $user->email)],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return ApiResponse::error('Password saat ini salah.', 422, 'invalid_current_password');
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        // Token perangkat lain dicabut; token yang sedang dipakai tetap berlaku.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        $this->audit->record('auth.password_changed', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['channel' => 'api'],
        ]);

        return ApiResponse::ok(null, 'Password berhasil diubah.');
    }

    /**
     * Hanya token sementara hasil login yang boleh dipakai di sini. tokenCan() tidak cukup
     * karena token penuh berkemampuan "*" dianggap boleh melakukan semuanya.
     */
    private function isTwoFactorToken(Request $request): bool
    {
        $token = $request->user()?->currentAccessToken();

        return $token !== null && in_array('two-factor', (array) $token->abilities, true) && ! in_array('*', (array) $token->abilities, true);
    }

    private function issueFullToken(User $user, string $deviceName, bool $viaTwoFactor = false): JsonResponse
    {
        $expiresAt = now()->addDays(self::TOKEN_DAYS);
        $token = $user->createToken($deviceName, ['*'], $expiresAt);

        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->record('auth.login', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['channel' => 'api', 'two_factor' => $viaTwoFactor, 'device' => $deviceName],
        ]);

        return ApiResponse::ok([
            'two_factor_required' => false,
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'must_change_password' => (bool) $user->must_change_password,
        ], 'Berhasil masuk.');
    }
}
