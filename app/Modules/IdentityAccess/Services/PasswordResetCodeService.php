<?php

namespace App\Modules\IdentityAccess\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Lupa password lewat kode email (aplikasi Android): kode 6 digit berlaku 10 menit, maksimal 5 kali salah,
 * sekali pakai. Kode yang benar ditukar dengan token reset acak (berlaku 10 menit) untuk membuat password baru.
 * Kode dan token disimpan sebagai hash.
 */
class PasswordResetCodeService
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    /** Kirim kode baru. false bila belum lewat jeda kirim ulang atau email kosong (tidak diberitahukan ke peminta). */
    public function issue(User $user, ?string $ip): bool
    {
        if (blank($user->email)) {
            return false;
        }

        $recent = DB::table('password_reset_codes')->where('user_id', $user->id)
            ->where('created_at', '>', now()->subSeconds(self::RESEND_SECONDS))->exists();
        if ($recent) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $code, $ip) {
            DB::table('password_reset_codes')->where('user_id', $user->id)->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);

            DB::table('password_reset_codes')->insert([
                'user_id' => $user->id,
                'code_hash' => $this->hash($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'ip_address' => $ip,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $minutes = self::CODE_TTL_MINUTES;
        Mail::raw(
            "Kode reset password KARAKSA WASTE Anda: {$code}\n\n"
            ."Berlaku {$minutes} menit dan hanya bisa dipakai sekali.\n"
            .'Jangan berikan kode ini kepada siapa pun. Abaikan email ini jika Anda tidak meminta reset password.',
            fn ($m) => $m->to($user->email)->subject('Kode reset password KARAKSA WASTE')
        );

        return true;
    }

    /**
     * Periksa kode. Bila benar: kembalikan ['ok', tokenReset]; selain itu [status, null].
     *
     * @return array{0: 'ok'|'invalid'|'expired'|'locked', 1: ?string}
     */
    public function verify(User $user, string $code): array
    {
        return DB::transaction(function () use ($user, $code) {
            $row = DB::table('password_reset_codes')->where('user_id', $user->id)
                ->whereNull('consumed_at')->whereNull('reset_token_hash')
                ->orderByDesc('id')->lockForUpdate()->first();

            if (! $row || now()->greaterThan($row->expires_at)) {
                return ['expired', null];
            }

            if ($row->attempts >= self::MAX_ATTEMPTS) {
                return ['locked', null];
            }

            if (hash_equals($row->code_hash, $this->hash($code))) {
                $token = Str::random(64);
                DB::table('password_reset_codes')->where('id', $row->id)->update([
                    'reset_token_hash' => $this->hash($token),
                    'reset_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                    'updated_at' => now(),
                ]);

                return ['ok', $token];
            }

            DB::table('password_reset_codes')->where('id', $row->id)
                ->update(['attempts' => $row->attempts + 1, 'updated_at' => now()]);

            return [($row->attempts + 1) >= self::MAX_ATTEMPTS ? 'locked' : 'invalid', null];
        });
    }

    /** Tukar token reset dengan hak mengganti password (sekali pakai). true bila token sah. */
    public function consumeToken(User $user, string $token): bool
    {
        return DB::transaction(function () use ($user, $token) {
            $row = DB::table('password_reset_codes')->where('user_id', $user->id)
                ->whereNull('consumed_at')->whereNotNull('reset_token_hash')
                ->orderByDesc('id')->lockForUpdate()->first();

            if (! $row || now()->greaterThan($row->reset_expires_at) || ! hash_equals($row->reset_token_hash, $this->hash($token))) {
                return false;
            }

            DB::table('password_reset_codes')->where('user_id', $user->id)->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);

            return true;
        });
    }

    private function hash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
