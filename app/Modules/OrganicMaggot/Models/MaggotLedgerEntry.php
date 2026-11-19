<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'entry_type',
    'direction',
    'amount',
    'balance_after',
    'reference_type',
    'reference_id',
    'reason',
    'actor_id',
    'occurred_at',
])]
class MaggotLedgerEntry extends Model
{
    protected $table = 'customer_maggot_ledger';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function typeLabel(): string
    {
        return match ($this->entry_type) {
            'credit' => __('Kredit'),
            'debit' => __('Debit'),
            'reversal' => __('Reversal'),
            'adjustment' => __('Penyesuaian'),
            default => (string) $this->entry_type,
        };
    }

    /** "1.250,5" dari "1250.500": desimal berlebih dibuang. */
    public static function trim(float|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    }

    /** Contoh: "250 kredit". */
    public static function formatCredit(float|string|null $value): string
    {
        return self::trim($value ?? 0).' kredit';
    }
}
