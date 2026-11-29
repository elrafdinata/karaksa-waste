<?php

namespace App\Modules\Archive\Models;

use App\Models\User;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Inventory\Models\Purchase;
use App\Modules\Inventory\Models\PurchaseRequest;
use App\Modules\Partnership\Models\Partner;
use App\Modules\Partnership\Models\Partnership;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['document_id', 'link_type', 'link_id', 'link_label', 'note', 'created_by'])]
class DocumentLink extends Model
{
    /**
     * Jenis data yang boleh ditautkan: kelas model, kolom kode, kolom nama (opsional).
     * Nasabah akan ditambahkan setelah modul portalnya ada.
     *
     * @return array<string, array{label: string, model: class-string<Model>, code: string, name: string|null}>
     */
    public static function targets(): array
    {
        return [
            'partner' => ['label' => __('Mitra'), 'model' => Partner::class, 'code' => 'partner_code', 'name' => 'name'],
            'partnership' => ['label' => __('Kerja sama'), 'model' => Partnership::class, 'code' => 'partnership_code', 'name' => null],
            'purchase_request' => ['label' => __('Permintaan pembelian'), 'model' => PurchaseRequest::class, 'code' => 'request_code', 'name' => null],
            'purchase' => ['label' => __('Pembelian'), 'model' => Purchase::class, 'code' => 'purchase_code', 'name' => 'vendor'],
            'cash_transaction' => ['label' => __('Transaksi kas'), 'model' => CashTransaction::class, 'code' => 'transaction_code', 'name' => null],
        ];
    }

    public function typeLabel(): string
    {
        return self::targets()[$this->link_type]['label'] ?? $this->link_type;
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
