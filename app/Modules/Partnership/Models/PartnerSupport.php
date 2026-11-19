<?php

namespace App\Modules\Partnership\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'support_code',
    'partnership_id',
    'kind',
    'module',
    'description',
    'quantity',
    'unit',
    'amount',
    'received_on',
    'purpose',
    'item_condition',
    'evidence_note',
    'status',
    'cancel_reason',
    'idempotency_key',
    'cash_transaction_id',
    'created_by',
])]
class PartnerSupport extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'amount' => 'decimal:2',
            'received_on' => 'date',
        ];
    }

    public function partnership(): BelongsTo
    {
        return $this->belongsTo(Partnership::class);
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'money' => __('Uang'),
            'goods' => __('Barang'),
            'service' => __('Jasa'),
            default => (string) $this->kind,
        };
    }

    public function statusLabel(): string
    {
        return $this->status === 'cancelled' ? __('Dibatalkan') : __('Tercatat');
    }

    /** Keterangan alur lanjutan menurut jenis dukungan. */
    public function flowLabel(): string
    {
        if ($this->status !== 'recorded') {
            return '—';
        }

        return match ($this->kind) {
            'money' => $this->cash_transaction_id ? __('Sudah masuk buku kas') : __('Belum dicatat ke kas'),
            'goods' => __('Menunggu inventaris (bukan kas)'),
            default => __('Nilai estimasi saja (bukan kas)'),
        };
    }
}
