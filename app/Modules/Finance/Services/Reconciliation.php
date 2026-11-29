<?php

namespace App\Modules\Finance\Services;

use App\Modules\Customer\Models\Customer;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use Illuminate\Support\Facades\DB;

/**
 * Rekonsiliasi empat buku yang terpisah (Spesifikasi invariant 11): kas, saldo rupiah nasabah,
 * kredit maggot, dan stok fisik maggot. Hanya membaca. Setiap buku diperiksa terhadap dirinya sendiri:
 * jumlah masuk dikurangi keluar harus sama dengan saldo baris terakhir, dan tidak ada saldo negatif.
 */
class Reconciliation
{
    private const MAX_ISSUES = 20;

    /** @return array{ok: bool, cash: array, bank: array, maggot: array, stock: array, coverage: string} */
    public function run(): array
    {
        $cash = $this->cash();
        $bank = $this->bank();
        $maggot = $this->maggotCredit();
        $stock = $this->stock();
        $fund = $this->fund();
        $inventory = $this->inventory();

        return [
            'ok' => $cash['ok'] && $bank['ok'] && $maggot['ok'] && $stock['ok'] && $fund['ok'] && $inventory['ok'],
            'cash' => $cash,
            'bank' => $bank,
            'maggot' => $maggot,
            'stock' => $stock,
            'fund' => $fund,
            'inventory' => $inventory,
            // Informasi saja: kas dikurangi kewajiban saldo nasabah. Bukan pemeriksaan lulus/gagal.
            'coverage' => number_format(((int) round($cash['cents']) - (int) round($bank['cents'])) / 100, 2, '.', ''),
        ];
    }

    /** @return array{ok: bool, figure: string, cents: int, issues: list<array{label: string, expected: string, actual: string}>} */
    private function cash(): array
    {
        $issues = [];
        $names = CashAccount::pluck('name', 'id');

        [$total, $found] = $this->checkLedger('cash_ledger', 'cash_account_id', 'amount', 100, fn ($id) => (string) ($names[$id] ?? '#'.$id), $issues);

        // Setiap transaksi yang tercatat harus sepadan dengan buku kas: tercatat dihitung, di-reversal bersih nol.
        $txNet = 0;

        foreach (CashTransaction::where('status', 'posted')->selectRaw("direction, SUM(amount) AS total")->groupBy('direction')->get() as $row) {
            $txNet += ($row->direction === 'in' ? 1 : -1) * (int) round(((float) $row->total) * 100);
        }

        if ($txNet !== $total) {
            $issues[] = ['label' => __('Transaksi tercatat vs buku kas'), 'expected' => $this->money($txNet), 'actual' => $this->money($total)];
        }

        return ['ok' => $issues === [], 'figure' => $this->money($total), 'cents' => $total, 'issues' => $issues];
    }

    /** @return array{ok: bool, figure: string, cents: int, issues: list<array{label: string, expected: string, actual: string}>} */
    private function bank(): array
    {
        $issues = [];
        $codes = fn ($ids) => Customer::whereIn('id', $ids)->pluck('member_code', 'id');
        $labels = null;

        [$total] = $this->checkLedger('customer_bank_ledger', 'customer_id', 'amount', 100, function ($id) use (&$labels, $codes) {
            $labels ??= $codes(DB::table('customer_bank_ledger')->distinct()->pluck('customer_id'));

            return (string) ($labels[$id] ?? '#'.$id);
        }, $issues);

        // Pembayaran penarikan harus sama dengan debit buku besar bertipe pembayaran.
        $paid = (int) round(((float) DB::table('bank_payouts')->sum('amount')) * 100);
        $debited = (int) round(((float) DB::table('customer_bank_ledger')
            ->where('reference_type', 'bank_payout')->where('entry_type', 'debit')->where('direction', 'out')->sum('amount')) * 100);

        if ($paid !== $debited) {
            $issues[] = ['label' => __('Pembayaran penarikan vs debit buku besar'), 'expected' => $this->money($paid), 'actual' => $this->money($debited)];
        }

        return ['ok' => $issues === [], 'figure' => $this->money($total), 'cents' => $total, 'issues' => $issues];
    }

    /** @return array{ok: bool, figure: string, issues: list<array{label: string, expected: string, actual: string}>} */
    private function maggotCredit(): array
    {
        $issues = [];
        $labels = null;

        [$total] = $this->checkLedger('customer_maggot_ledger', 'customer_id', 'amount', 1000, function ($id) use (&$labels) {
            $labels ??= Customer::whereIn('id', DB::table('customer_maggot_ledger')->distinct()->pluck('customer_id'))->pluck('member_code', 'id');

            return (string) ($labels[$id] ?? '#'.$id);
        }, $issues);

        return ['ok' => $issues === [], 'figure' => $this->trim($total / 1000).' '.__('kredit'), 'issues' => $issues];
    }

    /** @return array{ok: bool, figure: string, issues: list<array{label: string, expected: string, actual: string}>} */
    private function stock(): array
    {
        $issues = [];
        $batches = MaggotBatch::pluck('batch_code', 'id');

        // Stok dikelompokkan per (batch, produk).
        $rows = DB::table('maggot_batch_movements')
            ->selectRaw("batch_id, product_id, MAX(unit) AS unit, SUM(CASE WHEN direction = 'in' THEN quantity ELSE -quantity END) AS net, MAX(id) AS last_id, MIN(balance_after) AS min_balance")
            ->groupBy('batch_id', 'product_id')
            ->get();

        $last = DB::table('maggot_batch_movements')->whereIn('id', $rows->pluck('last_id'))->pluck('balance_after', 'id');
        $perUnit = [];

        foreach ($rows as $r) {
            $net = (int) round(((float) $r->net) * 1000);
            $bal = (int) round(((float) $last[$r->last_id]) * 1000);
            $perUnit[$r->unit] = ($perUnit[$r->unit] ?? 0) + $bal;
            $label = ($batches[$r->batch_id] ?? '#'.$r->batch_id).' / produk '.$r->product_id;

            if ($net !== $bal && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $label, 'expected' => $this->trim($net / 1000).' '.$r->unit, 'actual' => $this->trim($bal / 1000).' '.$r->unit];
            }

            if ($bal < 0 || (float) $r->min_balance < 0) {
                $issues[] = ['label' => $label.' ('.__('saldo negatif').')', 'expected' => '≥ 0', 'actual' => $this->trim($bal / 1000).' '.$r->unit];
            }
        }

        $figure = collect($perUnit)->map(fn ($milli, $unit) => $this->trim($milli / 1000).' '.$unit)->implode(' · ') ?: '0';

        return ['ok' => $issues === [], 'figure' => $figure, 'issues' => $issues];
    }

    /** @return array{ok: bool, figure: string, issues: list<array{label: string, expected: string, actual: string}>} */
    private function inventory(): array
    {
        $issues = [];

        $in = DB::table('inventory_movements')->whereNotNull('destination_location_id')
            ->selectRaw('item_id, destination_location_id AS loc, SUM(quantity) AS total')->groupBy('item_id', 'destination_location_id')->get();
        $out = DB::table('inventory_movements')->whereNotNull('source_location_id')
            ->selectRaw('item_id, source_location_id AS loc, SUM(quantity) AS total')->groupBy('item_id', 'source_location_id')->get();

        $expected = [];

        foreach ($in as $r) {
            $expected[$r->item_id.'-'.$r->loc] = ($expected[$r->item_id.'-'.$r->loc] ?? 0) + (int) round(((float) $r->total) * 1000);
        }

        foreach ($out as $r) {
            $expected[$r->item_id.'-'.$r->loc] = ($expected[$r->item_id.'-'.$r->loc] ?? 0) - (int) round(((float) $r->total) * 1000);
        }

        $actual = [];
        $withStock = [];

        foreach (DB::table('inventory_stocks')->get() as $r) {
            $milli = (int) round(((float) $r->quantity) * 1000);
            $actual[$r->item_id.'-'.$r->location_id] = $milli;

            if ($milli > 0) {
                $withStock[$r->item_id] = true;
            }
        }

        $items = InventoryItem::pluck('name', 'id');
        $locations = StockLocation::pluck('name', 'id');

        foreach (array_unique(array_merge(array_keys($expected), array_keys($actual))) as $key) {
            [$itemId, $locId] = explode('-', $key);
            $exp = $expected[$key] ?? 0;
            $act = $actual[$key] ?? 0;
            $label = ($items[$itemId] ?? '#'.$itemId).' / '.($locations[$locId] ?? '#'.$locId);

            if ($exp !== $act && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $label, 'expected' => $this->trim($exp / 1000), 'actual' => $this->trim($act / 1000)];
            }

            if ($act < 0 && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $label.' ('.__('saldo negatif').')', 'expected' => '≥ 0', 'actual' => $this->trim($act / 1000)];
            }
        }

        return ['ok' => $issues === [], 'figure' => count($withStock).' '.__('barang berstok'), 'issues' => $issues];
    }

    /** @return array{ok: bool, figure: string, issues: list<array{label: string, expected: string, actual: string}>} */
    private function fund(): array
    {
        $issues = [];

        $sources = DB::table('fund_sources')->where('status', 'active')->get();
        $sourceTotal = 0;
        $usedTotal = 0;

        $allocs = DB::table('fund_allocations')->where('status', 'active')->get();
        $in = DB::table('fund_transfers')->where('status', 'approved')->selectRaw('to_allocation_id AS id, SUM(amount) AS s')->groupBy('to_allocation_id')->pluck('s', 'id');
        $out = DB::table('fund_transfers')->where('status', 'approved')->selectRaw('from_allocation_id AS id, SUM(amount) AS s')->groupBy('from_allocation_id')->pluck('s', 'id');
        $used = DB::table('fund_usages')->where('status', 'recorded')->selectRaw('allocation_id AS id, SUM(amount) AS s')->groupBy('allocation_id')->pluck('s', 'id');
        $allocatedBySource = [];

        foreach ($allocs as $a) {
            $remaining = (int) round(((float) $a->amount + (float) ($in[$a->id] ?? 0) - (float) ($out[$a->id] ?? 0) - (float) ($used[$a->id] ?? 0)) * 100);
            $allocatedBySource[$a->fund_source_id] = ($allocatedBySource[$a->fund_source_id] ?? 0) + (int) round(((float) $a->amount) * 100);
            $usedTotal += (int) round(((float) ($used[$a->id] ?? 0)) * 100);

            if ($remaining < 0 && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $a->allocation_code.' ('.__('sisa alokasi negatif').')', 'expected' => '≥ 0', 'actual' => $this->money($remaining)];
            }
        }

        foreach ($sources as $s) {
            $total = (int) round(((float) $s->total_amount) * 100);
            $sourceTotal += $total;

            if (($allocatedBySource[$s->id] ?? 0) > $total && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $s->source_code.' ('.__('alokasi melebihi dana').')', 'expected' => '≤ '.$this->money($total), 'actual' => $this->money($allocatedBySource[$s->id])];
            }
        }

        // Setiap penggunaan harus tertaut ke pengeluaran kas yang masih tercatat dan nominalnya sama.
        $badUsages = DB::table('fund_usages')
            ->join('cash_transactions', 'cash_transactions.id', '=', 'fund_usages.cash_transaction_id')
            ->where('fund_usages.status', 'recorded')
            ->where(fn ($q) => $q->where('cash_transactions.status', '!=', 'posted')->orWhereColumn('cash_transactions.amount', '!=', 'fund_usages.amount'))
            ->pluck('fund_usages.usage_code');

        foreach ($badUsages as $code) {
            if (count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $code, 'expected' => __('sepadan dengan kas tercatat'), 'actual' => __('tidak sepadan')];
            }
        }

        // Total sumber dana tidak boleh melebihi kas bantuan mitra yang tercatat.
        $categoryId = DB::table('finance_categories')->where('code', 'BANTUAN_MITRA')->value('id');
        $cashIn = $categoryId
            ? (int) round(((float) DB::table('cash_transactions')->where('category_id', $categoryId)->where('status', 'posted')->sum('amount')) * 100)
            : 0;

        if ($sourceTotal > $cashIn) {
            $issues[] = ['label' => __('Total sumber dana vs kas bantuan mitra'), 'expected' => '≤ '.$this->money($cashIn), 'actual' => $this->money($sourceTotal)];
        }

        return ['ok' => $issues === [], 'figure' => $this->money($sourceTotal - $usedTotal).' '.__('sisa dana'), 'issues' => $issues];
    }

    /**
     * Periksa satu buku besar bergaris saldo: per grup, jumlah masuk-keluar harus sama dengan saldo baris terakhir.
     *
     * @param  list<array{label: string, expected: string, actual: string}>  $issues
     * @return array{0: int, 1: int} [total saldo dalam satuan terkecil, jumlah grup]
     */
    private function checkLedger(string $table, string $groupColumn, string $amountColumn, int $scale, callable $label, array &$issues): array
    {
        $rows = DB::table($table)
            ->selectRaw("$groupColumn AS gid, SUM(CASE WHEN direction = 'in' THEN $amountColumn ELSE -$amountColumn END) AS net, MAX(id) AS last_id, MIN(balance_after) AS min_balance")
            ->groupBy($groupColumn)
            ->get();

        $last = DB::table($table)->whereIn('id', $rows->pluck('last_id'))->pluck('balance_after', 'id');
        $total = 0;

        foreach ($rows as $r) {
            $net = (int) round(((float) $r->net) * $scale);
            $bal = (int) round(((float) $last[$r->last_id]) * $scale);
            $total += $bal;

            if ($net !== $bal && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $label($r->gid), 'expected' => $this->fmt($net, $scale), 'actual' => $this->fmt($bal, $scale)];
            }

            if (($bal < 0 || (float) $r->min_balance < 0) && count($issues) < self::MAX_ISSUES) {
                $issues[] = ['label' => $label($r->gid).' ('.__('saldo negatif').')', 'expected' => '≥ 0', 'actual' => $this->fmt($bal, $scale)];
            }
        }

        return [$total, $rows->count()];
    }

    private function fmt(int $units, int $scale): string
    {
        return $scale === 100 ? $this->money($units) : $this->trim($units / $scale);
    }

    private function money(int $cents): string
    {
        return 'Rp '.number_format($cents / 100, 0, ',', '.');
    }

    private function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
