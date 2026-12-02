<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

class AuthApiTest extends ApiTestCase
{
    public function test_ping_terbuka_dan_berformat_amplop(): void
    {
        $this->api('GET', '/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.app', 'KARAKSA WASTE');
    }

    public function test_endpoint_terlindungi_menolak_tanpa_token(): void
    {
        foreach (['/api/v1/me', '/api/v1/dashboard', '/api/v1/notifications', '/api/v1/notifications/unread-count'] as $uri) {
            $this->api('GET', $uri)
                ->assertStatus(401)
                ->assertJsonPath('success', false)
                ->assertJsonPath('code', 'unauthenticated');
        }
    }

    public function test_token_palsu_ditolak(): void
    {
        $this->api('GET', '/api/v1/me', [], '1|tokenpalsutokenpalsutokenpalsu')
            ->assertStatus(401)
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_login_salah_password_dan_akun_tak_dikenal_memberi_pesan_sama(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');

        $a = $this->login($user->username, 'password-salah-123');
        $b = $this->login('tidak.ada.akun', 'password-salah-123');

        $a->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
        $b->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
        $this->assertSame($a->json('message'), $b->json('message'));
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = $this->makeUser('petugas_bank_sampah', ['status' => 'inactive']);

        $this->login($user->username)->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
    }

    public function test_login_role_apa_pun_wajib_2fa_lalu_token_penuh_bisa_dipakai(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');

        $res = $this->login($user->username)->assertOk()
            ->assertJsonPath('data.two_factor_required', true);
        $temp = $res->json('data.token');
        $this->assertNotEmpty($temp);

        // Sebelum kode benar, token sementara tidak boleh dipakai.
        $this->api('GET', '/api/v1/me', [], $temp)->assertStatus(403)->assertJsonPath('code', 'two_factor_required');

        $this->setKnownOtp($user);
        $full = $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp)
            ->assertOk()->assertJsonPath('data.two_factor_required', false)->json('data.token');

        $this->api('GET', '/api/v1/me', [], $full)
            ->assertOk()
            ->assertJsonPath('data.username', $user->username)
            ->assertJsonPath('data.primary_role', 'petugas_bank_sampah')
            ->assertJsonMissingPath('data.password');

        $this->assertTrue(DB::table('audit_logs')->where('action', 'auth.login')->exists());
    }

    public function test_login_bisa_memakai_email(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');

        $this->login($user->email)->assertOk();
    }

    public function test_login_gagal_dicatat_di_audit(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $this->login($user->username, 'salah-salah-1')->assertStatus(401);

        $this->assertTrue(DB::table('audit_logs')->where('action', 'auth.login_failed')->exists());
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');

        for ($i = 0; $i < 5; $i++) {
            $this->login($user->username, 'salah-salah-1')->assertStatus(401);
        }

        $this->login($user->username, 'salah-salah-1')
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_attempts');

        // Password benar pun tetap ditahan selama masa tunggu.
        $this->login($user->username)->assertStatus(429);
    }

    public function test_role_wajib_2fa_hanya_mendapat_token_sementara(): void
    {
        $user = $this->makeUser('bendahara');

        $res = $this->login($user->username)->assertOk()
            ->assertJsonPath('data.two_factor_required', true);
        $temp = $res->json('data.token');

        // Token sementara tidak boleh dipakai untuk API biasa.
        $this->api('GET', '/api/v1/me', [], $temp)
            ->assertStatus(403)
            ->assertJsonPath('code', 'two_factor_required');
        $this->api('GET', '/api/v1/dashboard', [], $temp)->assertStatus(403);

        $this->assertSame(1, DB::table('two_factor_challenges')->where('user_id', $user->id)->count());
    }

    public function test_kode_2fa_benar_menukar_token_sementara_dengan_token_penuh(): void
    {
        $user = $this->makeUser('bendahara');
        $temp = $this->login($user->username)->json('data.token');
        $this->setKnownOtp($user);

        $full = $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp)
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', false)
            ->json('data.token');

        $this->api('GET', '/api/v1/me', [], $full)->assertOk()->assertJsonPath('data.primary_role', 'bendahara');
        // Token sementara sudah dicabut.
        $this->api('GET', '/api/v1/me', [], $temp)->assertStatus(401);
    }

    public function test_kode_2fa_hanya_bisa_dipakai_sekali(): void
    {
        $user = $this->makeUser('bendahara');
        $temp = $this->login($user->username)->json('data.token');
        $this->setKnownOtp($user);

        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp)->assertOk();

        // Login ulang menghasilkan kode baru; kode lama (sudah dipakai) tidak berlaku lagi.
        $temp2 = $this->login($user->username)->json('data.token');
        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp2)
            ->assertStatus(422)
            ->assertJsonPath('code', 'two_factor_invalid');
    }

    public function test_kode_2fa_salah_ditolak_lalu_terkunci_setelah_lima_kali(): void
    {
        $user = $this->makeUser('bendahara');
        $temp = $this->login($user->username)->json('data.token');
        $this->setKnownOtp($user);

        for ($i = 0; $i < 4; $i++) {
            $this->api('POST', '/api/v1/auth/two-factor', ['code' => '000000'], $temp)
                ->assertStatus(422)->assertJsonPath('code', 'two_factor_invalid');
        }

        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '000000'], $temp)
            ->assertStatus(422)->assertJsonPath('code', 'two_factor_locked');

        // Kode yang benar pun ditolak setelah terkunci.
        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp)
            ->assertStatus(422)->assertJsonPath('code', 'two_factor_locked');
    }

    public function test_kode_2fa_kedaluwarsa_ditolak(): void
    {
        $user = $this->makeUser('bendahara');
        $temp = $this->login($user->username)->json('data.token');
        $this->setKnownOtp($user);
        DB::table('two_factor_challenges')->where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $temp)
            ->assertStatus(422)->assertJsonPath('code', 'two_factor_expired');
    }

    public function test_token_penuh_tidak_bisa_dipakai_untuk_verifikasi_2fa(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $full = $this->fullToken($user);

        $this->api('POST', '/api/v1/auth/two-factor', ['code' => '123456'], $full)->assertStatus(403);
    }

    public function test_logout_mencabut_token(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);

        $this->api('POST', '/api/v1/auth/logout', [], $token)->assertOk();
        $this->api('GET', '/api/v1/me', [], $token)->assertStatus(401);
    }

    public function test_akun_yang_dinonaktifkan_setelah_login_langsung_ditolak(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);

        $user->forceFill(['status' => 'inactive'])->save();

        $this->api('GET', '/api/v1/me', [], $token)->assertStatus(401);
    }

    public function test_password_sementara_memblokir_api_sampai_diganti(): void
    {
        $user = $this->makeUser('petugas_bank_sampah', ['must_change_password' => true]);
        $token = $this->fullToken($user);

        $this->api('GET', '/api/v1/me', [], $token)->assertStatus(403)->assertJsonPath('code', 'password_change_required');
        $this->api('GET', '/api/v1/dashboard', [], $token)->assertStatus(403);

        $baru = 'Gunung-Biru-7421';
        $this->api('PUT', '/api/v1/auth/password', [
            'current_password' => self::PASSWORD, 'password' => $baru, 'password_confirmation' => $baru,
        ], $token)->assertOk();

        $this->api('GET', '/api/v1/me', [], $token)->assertOk()->assertJsonPath('data.must_change_password', false);
        $this->login($user->username, $baru)->assertOk();
    }

    public function test_ganti_password_menolak_password_lemah_dan_password_lama_salah(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);

        $this->api('PUT', '/api/v1/auth/password', [
            'current_password' => self::PASSWORD, 'password' => 'pendek1', 'password_confirmation' => 'pendek1',
        ], $token)->assertStatus(422)->assertJsonPath('code', 'validation_failed');

        $this->api('PUT', '/api/v1/auth/password', [
            'current_password' => self::PASSWORD, 'password' => 'password12345', 'password_confirmation' => 'password12345',
        ], $token)->assertStatus(422);

        $baru = 'Gunung-Biru-7421';
        $this->api('PUT', '/api/v1/auth/password', [
            'current_password' => 'bukan-password-lama', 'password' => $baru, 'password_confirmation' => $baru,
        ], $token)->assertStatus(422)->assertJsonPath('code', 'invalid_current_password');

        // Password lama tetap berlaku.
        $this->login($user->username)->assertOk();
    }

    public function test_ganti_password_mencabut_token_perangkat_lain_tetapi_bukan_yang_dipakai(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $dipakai = $this->fullToken($user);
        $lain = $this->fullToken($user);

        $baru = 'Gunung-Biru-7421';
        $this->api('PUT', '/api/v1/auth/password', [
            'current_password' => self::PASSWORD, 'password' => $baru, 'password_confirmation' => $baru,
        ], $dipakai)->assertOk();

        $this->api('GET', '/api/v1/me', [], $dipakai)->assertOk();
        $this->api('GET', '/api/v1/me', [], $lain)->assertStatus(401);
    }
}
