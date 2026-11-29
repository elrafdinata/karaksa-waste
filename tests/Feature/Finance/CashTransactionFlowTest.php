<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Services\CashLedger;
use App\Modules\Finance\Services\CashTransactionManager;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** Alur transaksi kas: maker-checker, idempotensi, reversal, periode tertutup. */
class CashTransactionFlowTest extends TestCase
{
    use CreatesUsers;

    private CashTransactionManager $manager;

    private User $maker;

    private User $checker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->manager = app(CashTransactionManager::class);
        $this->maker = $this->makeUser('bendahara');
        $this->checker = $this->makeUser('bendahara');
    }

    private function payload(string $category, string $amount, array $extra = []): array
    {
        return array_merge([
            'cash_account_id' => $this->cashAccountId(),
            'category_id' => $this->categoryId($category),
            'amount' => $amount,
            'occurred_on' => now()->toDateString(),
            'description' => 'Tes transaksi',
        ], $extra);
    }

    private function submit(string $category, string $amount, ?string $key = null, array $extra = []): CashTransaction
    {
        return $this->manager->request($this->maker, $this->payload($category, $amount, $extra), $key ?? uniqid('k-', true));
    }

    private function balance(): string
    {
        return app(CashLedger::class)->balance($this->cashAccountId());
    }

    private function postedIn(string $amount): CashTransaction
    {
        $t = $this->submit('MASUK_LAIN', $amount);

        return $this->manager->approve($this->checker, $t);
    }

    public function test_pengajuan_berstatus_menunggu_dan_kas_belum_berubah(): void
    {
        $t = $this->submit('MASUK_LAIN', '150000');

        $this->assertSame('pending', $t->status);
        $this->assertSame('in', $t->direction);
        $this->assertSame(0, CashLedgerEntry::count());
        $this->assertSame('0.00', $this->balance());
    }

    public function test_kunci_idempotensi_yang_sama_tidak_membuat_transaksi_ganda(): void
    {
        $a = $this->submit('MASUK_LAIN', '150000', 'kunci-sama');
        $b = $this->submit('MASUK_LAIN', '150000', 'kunci-sama');

        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, CashTransaction::count());
    }

    public function test_pembuat_tidak_boleh_menyetujui_transaksinya_sendiri(): void
    {
        $t = $this->submit('MASUK_LAIN', '150000');

        $this->assertRejected(fn () => $this->manager->approve($this->maker, $t), 'transaction');

        $this->assertSame('pending', $t->fresh()->status);
        $this->assertSame(0, CashLedgerEntry::count());
        $this->assertSame('0.00', $this->balance());
    }

    public function test_persetujuan_orang_lain_memasukkan_ke_kas_dan_tercatat_di_audit(): void
    {
        $t = $this->submit('MASUK_LAIN', '150000');
        $this->manager->approve($this->checker, $t);

        $t->refresh();
        $this->assertSame('posted', $t->status);
        $this->assertSame($this->checker->id, (int) $t->approved_by);
        $this->assertSame('150000.00', $this->balance());
        $this->assertSame(1, CashLedgerEntry::where('cash_transaction_id', $t->id)->where('entry_type', 'posting')->count());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'cash_transaction.requested')->exists());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'cash_transaction.approved')->exists());
    }

    public function test_transaksi_yang_sudah_diproses_tidak_bisa_disetujui_ulang(): void
    {
        $t = $this->postedIn('150000');

        $this->assertRejected(fn () => $this->manager->approve($this->checker, $t), 'transaction');

        $this->assertSame('150000.00', $this->balance());
        $this->assertSame(1, CashLedgerEntry::count());
    }

    public function test_kas_keluar_melebihi_saldo_gagal_disetujui_dan_tetap_menunggu(): void
    {
        $this->postedIn('100000');
        $out = $this->submit('OPERASIONAL', '100000.01');

        $this->assertRejected(fn () => $this->manager->approve($this->checker, $out), 'cash');

        $this->assertSame('pending', $out->fresh()->status);
        $this->assertSame('100000.00', $this->balance());
        $this->assertSame(1, CashLedgerEntry::count());
    }

    public function test_kas_keluar_yang_cukup_saldo_mengurangi_kas(): void
    {
        $this->postedIn('100000');
        $out = $this->submit('OPERASIONAL', '40000');
        $this->manager->approve($this->checker, $out);

        $this->assertSame('60000.00', $this->balance());
    }

    public function test_reversal_menulis_baris_pembalik_dan_riwayat_tetap_ada(): void
    {
        $t = $this->postedIn('150000');
        $this->manager->reverse($this->checker, $t, 'Salah catat');

        $t->refresh();
        $this->assertSame('reversed', $t->status);
        $this->assertSame('Salah catat', $t->reverse_reason);
        $this->assertSame('0.00', $this->balance());
        $this->assertSame(2, CashLedgerEntry::where('cash_transaction_id', $t->id)->count());
        $this->assertSame(1, CashLedgerEntry::where('cash_transaction_id', $t->id)->where('entry_type', 'reversal')->count());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'cash_transaction.reversed')->exists());
    }

    public function test_reversal_tidak_bisa_dilakukan_dua_kali(): void
    {
        $t = $this->postedIn('150000');
        $this->manager->reverse($this->checker, $t, 'Salah catat');

        $this->assertRejected(fn () => $this->manager->reverse($this->checker, $t, 'Sekali lagi'), 'transaction');

        $this->assertSame('0.00', $this->balance());
        $this->assertSame(2, CashLedgerEntry::count());
    }

    public function test_transaksi_menunggu_tidak_bisa_di_reversal(): void
    {
        $t = $this->submit('MASUK_LAIN', '150000');

        $this->assertRejected(fn () => $this->manager->reverse($this->checker, $t, 'Coba'), 'transaction');
        $this->assertSame('pending', $t->fresh()->status);
    }

    public function test_reversal_yang_membuat_saldo_minus_ditolak(): void
    {
        $in = $this->postedIn('100000');
        $out = $this->submit('OPERASIONAL', '80000');
        $this->manager->approve($this->checker, $out);

        $this->assertRejected(fn () => $this->manager->reverse($this->checker, $in, 'Batalkan pemasukan'), 'cash');

        $this->assertSame('posted', $in->fresh()->status);
        $this->assertSame('20000.00', $this->balance());
    }

    public function test_tolak_dan_batalkan_tidak_mengubah_kas(): void
    {
        $a = $this->submit('MASUK_LAIN', '1000');
        $b = $this->submit('MASUK_LAIN', '2000');

        $this->manager->reject($this->checker, $a, 'Tidak sesuai');
        $this->manager->cancel($this->maker, $b, 'Salah input');

        $this->assertSame('rejected', $a->fresh()->status);
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame(0, CashLedgerEntry::count());
    }

    public function test_transaksi_yang_ditolak_tidak_bisa_disetujui_kemudian(): void
    {
        $a = $this->submit('MASUK_LAIN', '1000');
        $this->manager->reject($this->checker, $a, 'Tidak sesuai');

        $this->assertRejected(fn () => $this->manager->approve($this->checker, $a), 'transaction');
        $this->assertSame(0, CashLedgerEntry::count());
    }

    public function test_kategori_sistem_tidak_bisa_dipakai_untuk_transaksi_manual(): void
    {
        $this->assertRejected(fn () => $this->submit('PENJ_MAGGOT', '1000'), 'transaction');
        $this->assertSame(0, CashTransaction::count());
    }

    public function test_nominal_nol_ditolak(): void
    {
        $this->assertRejected(fn () => $this->submit('MASUK_LAIN', '0'), 'transaction');
        $this->assertSame(0, CashTransaction::count());
    }

    public function test_periode_tertutup_menolak_pengajuan_dan_persetujuan(): void
    {
        $period = now()->format('Y-m');
        $pending = $this->submit('MASUK_LAIN', '5000');

        DB::table('finance_periods')->insert([
            'period' => $period, 'status' => 'closed', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertRejected(fn () => $this->submit('MASUK_LAIN', '1000'), 'period');
        $this->assertRejected(fn () => $this->manager->approve($this->checker, $pending), 'period');

        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame(0, CashLedgerEntry::count());
    }
}
