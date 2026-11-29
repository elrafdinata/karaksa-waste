<?php

namespace Tests\Feature\WasteBank;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerCategory;
use App\Modules\WasteBank\Models\BankLedgerEntry;
use App\Modules\WasteBank\Services\BankLedger;
use Illuminate\Database\QueryException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** Buku besar saldo nasabah (Rp): satu pintu, tidak pernah minus, koreksi lewat entri baru. */
class BankLedgerTest extends TestCase
{
    use CreatesUsers;

    private BankLedger $ledger;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->ledger = app(BankLedger::class);

        $category = CustomerCategory::create(['code' => 'UMUM', 'name' => 'Umum', 'is_active' => true]);
        $this->customer = $this->newCustomer($category, 'NSB-T0001', 'Nasabah Satu');
    }

    private function newCustomer(CustomerCategory $category, string $code, string $name): Customer
    {
        return Customer::create([
            'member_code' => $code,
            'customer_category_id' => $category->id,
            'name' => $name,
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);
    }

    public function test_setoran_menambah_dan_penarikan_mengurangi_saldo(): void
    {
        $this->ledger->post($this->customer, 'credit', 'in', '75000', null, 'bank_deposit', 1);
        $entry = $this->ledger->post($this->customer, 'debit', 'out', '25000', null, 'bank_payout', 1);

        $this->assertSame('50000.00', (string) $entry->balance_after);
        $this->assertSame('50000.00', $this->ledger->balance($this->customer));
    }

    public function test_saldo_tidak_boleh_minus(): void
    {
        $this->ledger->post($this->customer, 'credit', 'in', '10000', null, 'bank_deposit', 1);

        $this->assertRejected(
            fn () => $this->ledger->post($this->customer, 'debit', 'out', '10000.01', null, 'bank_payout', 1),
            'balance'
        );

        $this->assertSame('10000.00', $this->ledger->balance($this->customer));
        $this->assertSame(1, BankLedgerEntry::count());
    }

    public function test_nilai_nol_ditolak(): void
    {
        $this->assertRejected(fn () => $this->ledger->post($this->customer, 'credit', 'in', '0', null, 'bank_deposit', 1), 'balance');
        $this->assertSame(0, BankLedgerEntry::count());
    }

    public function test_referensi_yang_sama_tidak_bisa_dikreditkan_dua_kali(): void
    {
        $this->ledger->post($this->customer, 'credit', 'in', '10000', null, 'bank_deposit', 7);

        try {
            $this->ledger->post($this->customer, 'credit', 'in', '10000', null, 'bank_deposit', 7);
            $this->fail('Kredit ganda untuk referensi yang sama seharusnya ditolak.');
        } catch (QueryException) {
            // diharapkan: batasan unik reference_type + reference_id + entry_type
        }

        $this->assertSame('10000.00', $this->ledger->balance($this->customer));
        $this->assertSame(1, BankLedgerEntry::count());
    }

    public function test_reversal_setoran_mengembalikan_saldo_dan_riwayat_tetap_ada(): void
    {
        $this->ledger->post($this->customer, 'credit', 'in', '40000', null, 'bank_deposit', 3);
        $this->ledger->post($this->customer, 'reversal', 'out', '40000', null, 'bank_deposit', 3, 'Salah timbang');

        $this->assertSame('0.00', $this->ledger->balance($this->customer));
        $this->assertSame(2, BankLedgerEntry::count());
    }

    public function test_saldo_antar_nasabah_terpisah(): void
    {
        $other = $this->newCustomer(CustomerCategory::first(), 'NSB-T0002', 'Nasabah Dua');

        $this->ledger->post($this->customer, 'credit', 'in', '10000', null, 'bank_deposit', 1);
        $this->ledger->post($other, 'credit', 'in', '999', null, 'bank_deposit', 2);

        $this->assertSame('10000.00', $this->ledger->balance($this->customer));
        $this->assertSame('999.00', $this->ledger->balance($other));
    }

    public function test_pecahan_dihitung_tepat(): void
    {
        $this->ledger->post($this->customer, 'credit', 'in', '0.10', null, 'bank_deposit', 1);
        $this->ledger->post($this->customer, 'credit', 'in', '0.20', null, 'bank_deposit', 2);

        $this->assertSame('0.30', $this->ledger->balance($this->customer));
    }
}
