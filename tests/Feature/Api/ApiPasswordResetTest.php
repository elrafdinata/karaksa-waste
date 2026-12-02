<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ApiPasswordResetTest extends ApiTestCase
{
    private function setCode(User $user, string $code = '123456'): void
    {
        DB::table('password_reset_codes')->where('user_id', $user->id)->whereNull('consumed_at')
            ->update(['code_hash' => hash_hmac('sha256', $code, (string) config('app.key'))]);
    }

    public function test_alur_lengkap_email_kode_password_baru(): void
    {
        Mail::fake();
        $user = $this->makeUser('admin_operasional', ['email' => 'lupa@example.test']);
        $token = $this->fullToken($user);

        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'lupa@example.test'])->assertOk();
        $this->assertSame(1, DB::table('password_reset_codes')->where('user_id', $user->id)->count());
        $this->setCode($user);

        $res = $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'lupa@example.test', 'code' => '123456'])->assertOk();
        $reset = $res->json('data.reset_token');
        $this->assertSame(64, strlen($reset));

        $this->api('POST', '/api/v1/auth/forgot/reset', [
            'email' => 'lupa@example.test', 'reset_token' => $reset,
            'password' => 'Zq7-merapi-Kd4x', 'password_confirmation' => 'Zq7-merapi-Kd4x',
        ])->assertOk();

        // Login lama dicabut; password baru bisa dipakai (lalu 2FA karena semua role wajib).
        $this->api('GET', '/api/v1/me', [], $token)->assertStatus(401);
        $this->login('lupa@example.test', 'Zq7-merapi-Kd4x')->assertOk()->assertJsonPath('data.two_factor_required', true);
        $this->login('lupa@example.test')->assertStatus(401);
    }

    public function test_email_tidak_terdaftar_dijawab_sama_dan_tidak_mengirim_email(): void
    {
        Mail::fake();
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'tidakada@example.test'])->assertOk();
        $this->assertSame(0, DB::table('password_reset_codes')->count());
    }

    public function test_akun_nonaktif_tidak_dapat_kode(): void
    {
        $user = $this->makeUser('admin_operasional', ['email' => 'off@example.test', 'status' => 'inactive']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'off@example.test'])->assertOk();
        $this->assertSame(0, DB::table('password_reset_codes')->where('user_id', $user->id)->count());
    }

    public function test_kode_salah_dibatasi_lima_kali(): void
    {
        $user = $this->makeUser('admin_operasional', ['email' => 'salah@example.test']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'salah@example.test']);
        $this->setCode($user);

        for ($i = 0; $i < 4; $i++) {
            $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'salah@example.test', 'code' => '000000'])
                ->assertStatus(422)->assertJsonPath('code', 'reset_code_invalid');
        }
        $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'salah@example.test', 'code' => '000000'])
            ->assertStatus(422)->assertJsonPath('code', 'reset_code_locked');
        // Kode yang benar pun tidak lagi diterima setelah terkunci.
        $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'salah@example.test', 'code' => '123456'])
            ->assertStatus(422);
    }

    public function test_token_reset_hanya_sekali_pakai_dan_butuh_kode_benar_dulu(): void
    {
        $user = $this->makeUser('admin_operasional', ['email' => 'sekali@example.test']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'sekali@example.test']);
        $this->setCode($user);

        $payload = fn (string $t) => [
            'email' => 'sekali@example.test', 'reset_token' => $t,
            'password' => 'Zq7-merapi-Kd4x', 'password_confirmation' => 'Zq7-merapi-Kd4x',
        ];

        $this->api('POST', '/api/v1/auth/forgot/reset', $payload(str_repeat('a', 64)))->assertStatus(422);

        $reset = $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'sekali@example.test', 'code' => '123456'])->json('data.reset_token');
        $this->api('POST', '/api/v1/auth/forgot/reset', $payload($reset))->assertOk();
        $this->api('POST', '/api/v1/auth/forgot/reset', $payload($reset))->assertStatus(422);
    }

    public function test_password_lemah_ditolak(): void
    {
        $user = $this->makeUser('admin_operasional', ['email' => 'lemah@example.test']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'lemah@example.test']);
        $this->setCode($user);
        $reset = $this->api('POST', '/api/v1/auth/forgot/verify', ['email' => 'lemah@example.test', 'code' => '123456'])->json('data.reset_token');

        $this->api('POST', '/api/v1/auth/forgot/reset', [
            'email' => 'lemah@example.test', 'reset_token' => $reset, 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertStatus(422);
    }

    public function test_jeda_kirim_ulang_mencegah_banjir_email(): void
    {
        Mail::fake();
        $user = $this->makeUser('admin_operasional', ['email' => 'jeda@example.test']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'jeda@example.test']);
        $this->api('POST', '/api/v1/auth/forgot', ['email' => 'jeda@example.test']);
        $this->assertSame(1, DB::table('password_reset_codes')->where('user_id', $user->id)->count());
    }
}
