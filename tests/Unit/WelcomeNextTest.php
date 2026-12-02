<?php

namespace Tests\Unit;

use App\Modules\IdentityAccess\Http\Controllers\WelcomeController;
use PHPUnit\Framework\TestCase;

class WelcomeNextTest extends TestCase
{
    public function test_tujuan_yang_aman_dipertahankan(): void
    {
        $this->assertSame('/bank-sampah/saldo', WelcomeController::safeNext('/bank-sampah/saldo', 'app.test'));
        $this->assertSame('/keuangan?bulan=11', WelcomeController::safeNext('https://app.test/keuangan?bulan=11', 'app.test'));
    }

    public function test_tujuan_berbahaya_atau_kosong_kembali_ke_dashboard(): void
    {
        foreach ([null, '', 'https://jahat.example/dashboard', '//jahat.example', 'javascript:alert(1)', '/login', '/two-factor', '/selamat-datang', '/logout', '/a\\b', '/<script>'] as $bad) {
            $this->assertSame('/dashboard', WelcomeController::safeNext($bad, 'app.test'), (string) $bad);
        }
    }
}
