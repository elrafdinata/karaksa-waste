<?php

namespace App\Modules\Partnership\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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

    /** Barang: menunggu, diterima sebagian, atau sudah masuk stok (penerimaan aktif di modul Inventaris). */
    private function goodsFlowLabel(): string
    {
        $received = (float) DB::table('partner_goods_receipts')->where('support_id', $this->id)->where('status', 'recorded')->sum('quantity');

        if ($received <= 0) {
            return __('Menunggu inventaris (bukan kas)');
        }

        return $received + 0.0005 >= (float) $this->quantity ? __('Sudah masuk stok (bukan kas)') : __('Diterima sebagian ke stok (bukan kas)');
    }

    /** Keterangan alur lanjutan menurut jenis dukungan. */
    public function flowLabel(): string
    {
        if ($this->status !== 'recorded') {
            return '—';
        }

        return match ($this->kind) {
            'money' => $this->cash_transaction_id ? __('Sudah masuk buku kas') : __('Belum dicatat ke kas'),
            'goods' => $this->goodsFlowLabel(),
            default => __('Nilai estimasi saja (bukan kas)'),
        };
    }
}
