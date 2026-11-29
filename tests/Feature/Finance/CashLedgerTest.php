<?php

namespace Tests\Feature\Finance;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Services\CashLedger;
use Illuminate\Database\QueryException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** Buku besar kas: satu pintu, hitungan sen, saldo tidak boleh minus. */
class CashLedgerTest extends TestCase
{
    use CreatesUsers;

    private CashLedger $ledger;

    private CashAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->ledger = app(CashLedger::class);
        $this->account = CashAccount::where('code', 'KAS-UTAMA')->firstOrFail();
    }

    private function trx(string $direction = 'in'): CashTransaction
    {
        static $n = 0;
        $n++;

        return CashTransaction::create([
            'transaction_code' => 'TST-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'cash_account_id' => $this->account->id,
            'category_id' => $this->categoryId($direction === 'in' ? 'MASUK_LAIN' : 'KELUAR_LAIN'),
            'direction' => $direction,
            'amount' => '1.00',
            'occurred_on' => now()->toDateString(),
            'description' => 'Tes',
            'status' => 'pending',
        ]);
    }

    public function test_saldo_awal_nol(): void
    {
        $this->assertSame('0.00', $this->ledger->balance($this->account));
    }

    public function test_kas_masuk_menambah_dan_kas_keluar_mengurangi(): void
    {
        $this->ledger->post($this->account, $this->trx('in'), 'posting', 'in', '100000', null);
        $this->assertSame('100000.00', $this->ledger->balance($this->account));

        $entry = $this->ledger->post($this->account, $this->trx('out'), 'posting', 'out', '30000', null);
        $this->assertSame('70000.00', (string) $entry->balance_after);
        $this->assertSame('70000.00', $this->ledger->balance($this->account->id));
    }

    public function test_kas_keluar_melebihi_saldo_ditolak_dan_tidak_ada_baris_baru(): void
    {
        $this->ledger->post($this->account, $this->trx('in'), 'posting', 'in', '50000', null);

        $this->assertRejected(
            fn () => $this->ledger->post($this->account, $this->trx('out'), 'posting', 'out', '50000.01', null),
            'cash'
        );

        $this->assertSame(1, CashLedgerEntry::count());
        $this->assertSame('50000.00', $this->ledger->balance($this->account));
    }

    public function test_kas_keluar_tepat_sebesar_saldo_diizinkan_dan_menjadi_nol(): void
    {
        $this->ledger->post($this->account, $this->trx('in'), 'posting', 'in', '50000', null);
        $this->ledger->post($this->account, $this->trx('out'), 'posting', 'out', '50000', null);

        $this->assertSame('0.00', $this->ledger->balance($this->account));
    }

    public function test_nilai_nol_atau_negatif_ditolak(): void
    {
        $this->assertRejected(fn () => $this->ledger->post($this->account, $this->trx(), 'posting', 'in', '0', null), 'cash');
        $this->assertRejected(fn () => $this->ledger->post($this->account, $this->trx(), 'posting', 'in', '-500', null), 'cash');
        $this->assertSame(0, CashLedgerEntry::count());
    }

    public function test_hitungan_pecahan_tepat_tanpa_selisih_floating_point(): void
    {
        $this->ledger->post($this->account, $this->trx(), 'posting', 'in', '0.10', null);
        $this->ledger->post($this->account, $this->trx(), 'posting', 'in', '0.20', null);

        $this->assertSame('0.30', $this->ledger->balance($this->account));
    }

    public function test_satu_transaksi_tidak_bisa_diposting_dua_kali(): void
    {
        $transaction = $this->trx('in');
        $this->ledger->post($this->account, $transaction, 'posting', 'in', '10000', null);

        $this->expectException(QueryException::class);
        $this->ledger->post($this->account, $transaction, 'posting', 'in', '10000', null);
    }

    public function test_saldo_setiap_baris_konsisten_dengan_baris_sebelumnya(): void
    {
        $this->ledger->post($this->account, $this->trx('in'), 'posting', 'in', '1000', null);
        $this->ledger->post($this->account, $this->trx('in'), 'posting', 'in', '2500.50', null);
        $this->ledger->post($this->account, $this->trx('out'), 'posting', 'out', '700.25', null);

        $running = 0;
        foreach (CashLedgerEntry::orderBy('id')->get() as $entry) {
            $running += ($entry->direction === 'in' ? 1 : -1) * (int) round(((float) $entry->amount) * 100);
            $this->assertSame($running, (int) round(((float) $entry->balance_after) * 100));
        }
        $this->assertSame(280025, $running);
    }
}
