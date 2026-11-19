<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu menulis ke buku besar kas.
 * Baris rekening dikunci saat menulis sehingga saldo tidak dobel dan tidak pernah negatif (keputusan 2).
 * Hitungan memakai sen (bilangan bulat).
 */
class CashLedger
{
    public function post(
        CashAccount $account,
        CashTransaction $transaction,
        string $entryType,
        string $direction,
        string|float $amount,
        ?User $actor,
        ?string $reason = null,
    ): CashLedgerEntry {
        $cents = $this->toCents($amount);

        if ($cents <= 0) {
            throw ValidationException::withMessages(['cash' => [__('Nilai transaksi harus lebih dari nol.')]]);
        }

        return DB::transaction(function () use ($account, $transaction, $entryType, $direction, $cents, $actor, $reason) {
            CashAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();

            $last = CashLedgerEntry::where('cash_account_id', $account->id)->orderByDesc('id')->first();
            $balance = $last ? $this->toCents($last->balance_after) : 0;
            $new = $direction === 'in' ? $balance + $cents : $balance - $cents;

            if ($new < 0) {
                throw ValidationException::withMessages(['cash' => [__('Saldo kas tidak mencukupi. Saldo saat ini Rp :balance.', [
                    'balance' => number_format($balance / 100, 0, ',', '.'),
                ])]]);
            }

            return CashLedgerEntry::create([
                'cash_account_id' => $account->id,
                'cash_transaction_id' => $transaction->id,
                'entry_type' => $entryType,
                'direction' => $direction,
                'amount' => $this->fromCents($cents),
                'balance_after' => $this->fromCents($new),
                'reason' => $reason,
                'actor_id' => $actor?->id,
                'occurred_at' => now(),
            ]);
        });
    }

    /** Saldo saat ini (string "0.00"). */
    public function balance(CashAccount|int $account): string
    {
        $id = $account instanceof CashAccount ? $account->id : $account;
        $last = CashLedgerEntry::where('cash_account_id', $id)->orderByDesc('id')->first();

        return $last ? (string) $last->balance_after : '0.00';
    }

    public function toCents(string|float $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    public function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
