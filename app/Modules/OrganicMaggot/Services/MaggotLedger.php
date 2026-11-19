<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\OrganicMaggot\Models\MaggotLedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu menulis ke buku besar kredit maggot nasabah (satuan: kredit = gram setara).
 * Baris nasabah dikunci saat menulis; hitungan memakai bilangan bulat per seperseribu kredit.
 * Saldo kredit tidak pernah negatif dan terpisah dari saldo rupiah serta stok fisik.
 */
class MaggotLedger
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
    ): MaggotLedgerEntry {
        $milli = $this->toMilli($amount);

        if ($milli <= 0) {
            throw ValidationException::withMessages(['maggot' => [__('Nilai kredit harus lebih dari nol.')]]);
        }

        return DB::transaction(function () use ($customer, $entryType, $direction, $milli, $actor, $referenceType, $referenceId, $reason) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $last = MaggotLedgerEntry::where('customer_id', $customer->id)->orderByDesc('id')->first();
            $balance = $last ? $this->toMilli($last->balance_after) : 0;
            $new = $direction === 'in' ? $balance + $milli : $balance - $milli;

            if ($new < 0) {
                throw ValidationException::withMessages(['maggot' => [__('Saldo maggot nasabah tidak mencukupi.')]]);
            }

            return MaggotLedgerEntry::create([
                'customer_id' => $customer->id,
                'entry_type' => $entryType,
                'direction' => $direction,
                'amount' => $this->fromMilli($milli),
                'balance_after' => $this->fromMilli($new),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reason' => $reason,
                'actor_id' => $actor?->id,
                'occurred_at' => now(),
            ]);
        });
    }

    /** Saldo kredit saat ini (string "0.000"). */
    public function balance(Customer|int $customer): string
    {
        $id = $customer instanceof Customer ? $customer->id : $customer;
        $last = MaggotLedgerEntry::where('customer_id', $id)->orderByDesc('id')->first();

        return $last ? (string) $last->balance_after : '0.000';
    }

    public function toMilli(string|float $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    public function fromMilli(int $milli): string
    {
        return number_format($milli / 1000, 3, '.', '');
    }
}
