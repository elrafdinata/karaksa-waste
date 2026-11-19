<?php

namespace App\Modules\WasteBank\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\WasteBank\Models\BankLedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu menulis ke buku besar saldo nasabah.
 * Baris nasabah dikunci saat menulis sehingga saldo tidak dobel dan tidak pernah negatif.
 * Hitungan memakai sen (bilangan bulat) agar tidak terkena kesalahan pecahan.
 */
class BankLedger
{
    public function post(
        Customer $customer,
        string $entryType,
        string $direction,
        string|float $amount,
        ?User $actor,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
    ): BankLedgerEntry {
        $cents = $this->toCents($amount);

        if ($cents <= 0) {
            throw ValidationException::withMessages(['balance' => [__('Nilai transaksi harus lebih dari nol.')]]);
        }

        return DB::transaction(function () use ($customer, $entryType, $direction, $cents, $actor, $referenceType, $referenceId, $reason) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $last = BankLedgerEntry::where('customer_id', $customer->id)->orderByDesc('id')->first();
            $balance = $last ? $this->toCents($last->balance_after) : 0;
            $new = $direction === 'in' ? $balance + $cents : $balance - $cents;

            if ($new < 0) {
                throw ValidationException::withMessages(['balance' => [__('Saldo nasabah tidak mencukupi.')]]);
            }

            return BankLedgerEntry::create([
                'customer_id' => $customer->id,
                'entry_type' => $entryType,
                'direction' => $direction,
                'amount' => $this->fromCents($cents),
                'balance_after' => $this->fromCents($new),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reason' => $reason,
                'actor_id' => $actor?->id,
                'occurred_at' => now(),
            ]);
        });
    }

    /** Saldo saat ini (string "0.00"). */
    public function balance(Customer|int $customer): string
    {
        $id = $customer instanceof Customer ? $customer->id : $customer;
        $last = BankLedgerEntry::where('customer_id', $id)->orderByDesc('id')->first();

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
