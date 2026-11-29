<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishSale;
use App\Modules\Customer\Models\Customer;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Inventory\Models\Purchase;
use App\Modules\OrganicMaggot\Models\MaggotSale;
use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteBank\Models\BankPayout;
use App\Support\CodeSequence;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tombol "Catat ke kas" (keputusan 3): menghubungkan penjualan maggot, penjualan lele, dan pembayaran
 * penarikan Bank Sampah ke buku kas secara eksplisit. Satu sumber hanya dapat dicatat satu kali
 * (baris sumber dikunci). Transaksi dari sumber yang sudah tervalidasi langsung masuk kas (posted);
 * persetujuan orang lain hanya untuk transaksi kas manual.
 */
class CashLinker
{
    /** @var array<string, class-string> */
    public const MODELS = [
        'maggot_sale' => MaggotSale::class,
        'fish_sale' => FishSale::class,
        'bank_payout' => BankPayout::class,
        'partner_support' => PartnerSupport::class,
        'purchase' => Purchase::class,
    ];

    private const CATEGORY = [
        'maggot_sale' => 'PENJ_MAGGOT',
        'fish_sale' => 'PENJ_LELE',
        'bank_payout' => 'PAYOUT_BANK',
        'partner_support' => 'BANTUAN_MITRA',
        'purchase' => 'PENGADAAN',
    ];

    private const LIMIT = 200;

    public function __construct(
        private CodeSequence $codes,
        private CashLedger $ledger,
        private AuditLogger $audit,
        private PeriodGuard $periods,
    ) {
    }

    /**
     * Sumber yang belum dicatat ke kas.
     *
     * @return Collection<int, array{type: string, id: int, code: string, date: \Illuminate\Support\Carbon, party: string, amount: string, direction: string}>
     */
    public function unrecorded(): Collection
    {
        $items = collect();

        foreach (MaggotSale::where('status', 'recorded')->whereNull('cash_transaction_id')->orderBy('sold_at')->limit(self::LIMIT)->get() as $s) {
            $items->push(['type' => 'maggot_sale', 'id' => $s->id, 'code' => $s->sale_code, 'date' => $s->sold_at, 'party' => $s->buyer_name, 'amount' => (string) $s->total_amount, 'direction' => 'in']);
        }

        foreach (FishSale::where('status', 'recorded')->whereNull('cash_transaction_id')->orderBy('sold_at')->limit(self::LIMIT)->get() as $s) {
            $items->push(['type' => 'fish_sale', 'id' => $s->id, 'code' => $s->sale_code, 'date' => $s->sold_at, 'party' => $s->buyer_name, 'amount' => (string) $s->total_amount, 'direction' => 'in']);
        }

        $payouts = BankPayout::with('withdrawal')->whereNull('cash_transaction_id')->orderBy('paid_at')->limit(self::LIMIT)->get();
        $names = Customer::whereIn('id', $payouts->pluck('customer_id'))->pluck('name', 'id');

        foreach ($payouts as $p) {
            $items->push(['type' => 'bank_payout', 'id' => $p->id, 'code' => $p->withdrawal?->request_code ?? ('PAYOUT-'.$p->id), 'date' => $p->paid_at, 'party' => $names[$p->customer_id] ?? '—', 'amount' => (string) $p->amount, 'direction' => 'out']);
        }

        $supports = PartnerSupport::with('partnership.partner')->where('kind', 'money')->where('status', 'recorded')->whereNull('cash_transaction_id')->orderBy('received_on')->limit(self::LIMIT)->get();

        foreach ($supports as $s) {
            $items->push(['type' => 'partner_support', 'id' => $s->id, 'code' => $s->support_code, 'date' => $s->received_on, 'party' => $s->partnership->partner->name, 'amount' => (string) $s->amount, 'direction' => 'in']);
        }

        foreach (Purchase::with('request')->where('status', 'recorded')->whereNull('cash_transaction_id')->orderBy('purchased_on')->limit(self::LIMIT)->get() as $p) {
            $items->push(['type' => 'purchase', 'id' => $p->id, 'code' => $p->purchase_code, 'date' => $p->purchased_on, 'party' => $p->vendor, 'amount' => (string) $p->total_amount, 'direction' => 'out']);
        }

        return $items->sortBy(fn ($i) => $i['date']->timestamp)->values();
    }

    public function record(User $actor, string $type, int $id): CashTransaction
    {
        if (! isset(self::MODELS[$type])) {
            $this->fail(__('Jenis sumber tidak dikenal.'));
        }

        return DB::transaction(function () use ($actor, $type, $id) {
            $class = self::MODELS[$type];
            $source = $class::whereKey($id)->lockForUpdate()->firstOrFail();

            // Sudah dicatat: kembalikan transaksi yang ada (aman bila tombol ditekan dua kali).
            if ($source->cash_transaction_id !== null) {
                return CashTransaction::findOrFail($source->cash_transaction_id);
            }

            if ($type !== 'bank_payout' && $source->status !== 'recorded') {
                $this->fail(__('Sumber yang sudah di-reversal atau dibatalkan tidak dapat dicatat ke kas.'));
            }

            if ($type === 'partner_support' && $source->kind !== 'money') {
                $this->fail(__('Hanya dukungan berupa uang yang dapat dicatat ke kas.'));
            }

            [$direction, $amount, $date, $description, $party, $reference] = $this->describe($type, $source);

            $this->periods->assertOpen($date);

            $account = CashAccount::where('code', 'KAS-UTAMA')->where('is_active', true)->first();
            $category = FinanceCategory::where('code', self::CATEGORY[$type])->first();

            if (! $account || ! $category) {
                $this->fail(__('Rekening Kas Utama atau kategori keuangan belum tersedia. Jalankan seeder keuangan.'));
            }

            $transaction = CashTransaction::create([
                'transaction_code' => $this->codes->next('TRX', 6),
                'cash_account_id' => $account->id,
                'category_id' => $category->id,
                'direction' => $direction,
                'amount' => $amount,
                'occurred_on' => $date,
                'description' => $description,
                'counterparty' => $party,
                'payment_reference' => $reference,
                'source_type' => $type,
                'source_id' => $source->id,
                'status' => 'posted',
                'created_by' => $actor->id,
                'posted_at' => now(),
            ]);

            // Melempar ValidationException (rollback) bila saldo kas tidak cukup untuk kas keluar.
            $entry = $this->ledger->post($account, $transaction, 'posting', $direction, $amount, $actor);

            $source->update(['cash_transaction_id' => $transaction->id]);

            $this->audit->record('cash_transaction.recorded_from_source', 'finance', [
                'actor' => $actor,
                'entity_type' => 'cash_transaction',
                'entity_id' => $transaction->id,
                'after' => [
                    'transaction_code' => $transaction->transaction_code,
                    'source_type' => $type,
                    'source_id' => (int) $source->id,
                    'direction' => $direction,
                    'amount' => (string) $amount,
                    'balance_after' => (string) $entry->balance_after,
                ],
            ]);

            return $transaction;
        });
    }

    /** @return array{0: string, 1: string, 2: string, 3: string, 4: ?string, 5: ?string} */
    private function describe(string $type, object $source): array
    {
        if ($type === 'maggot_sale') {
            return ['in', (string) $source->total_amount, $source->sold_at->toDateString(),
                'Penjualan maggot '.$source->sale_code, $source->buyer_name, $source->payment_reference];
        }

        if ($type === 'fish_sale') {
            return ['in', (string) $source->total_amount, $source->sold_at->toDateString(),
                'Penjualan lele '.$source->sale_code, $source->buyer_name, $source->payment_reference];
        }

        if ($type === 'partner_support') {
            $partner = $source->partnership->partner->name;

            return ['in', (string) $source->amount, $source->received_on->toDateString(),
                'Dukungan mitra '.$source->support_code.' ('.$partner.')', $partner, $source->evidence_note ? mb_substr($source->evidence_note, 0, 100) : null];
        }

        if ($type === 'purchase') {
            return ['out', (string) $source->total_amount, $source->purchased_on->toDateString(),
                'Pembelian pengadaan '.$source->purchase_code.' ('.$source->vendor.')', $source->vendor, $source->evidence_note ? mb_substr($source->evidence_note, 0, 100) : null];
        }

        $code = $source->withdrawal?->request_code ?? ('PAYOUT-'.$source->id);

        return ['out', (string) $source->amount, $source->paid_at->toDateString(),
            'Pembayaran penarikan Bank Sampah '.$code, Customer::find($source->customer_id)?->name, $source->payment_reference];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['link' => [$message]]);
    }
}
