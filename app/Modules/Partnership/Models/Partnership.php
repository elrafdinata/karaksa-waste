<?php

namespace App\Modules\Partnership\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'partnership_code',
    'partner_id',
    'module',
    'support_type',
    'agreement_number',
    'agreement_summary',
    'start_date',
    'end_date',
    'status',
    'created_by',
])]
class Partnership extends Model
{
    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function supports(): HasMany
    {
        return $this->hasMany(PartnerSupport::class);
    }

    /** @return array<string, string> */
    public static function modules(): array
    {
        return [
            'umum' => __('Seluruh modul'),
            'bank_sampah' => __('Bank Sampah'),
            'maggot' => __('Maggot'),
            'lele' => __('Lele'),
            'residu' => __('Residu'),
            'inventaris' => __('Inventaris'),
            'keuangan' => __('Keuangan'),
        ];
    }

    /** @return array<string, string> */
    public static function supportTypes(): array
    {
        return [
            'uang' => __('Uang'),
            'barang' => __('Barang'),
            'jasa' => __('Jasa'),
            'sponsor' => __('Sponsor'),
            'operasional' => __('Dukungan operasional'),
            'campuran' => __('Campuran'),
        ];
    }

    /** @return array<string, string> */
    public static function statuses(): array
    {
        return ['active' => __('Berjalan'), 'ended' => __('Selesai'), 'cancelled' => __('Dibatalkan')];
    }

    public function moduleLabel(): string
    {
        return self::modules()[$this->module] ?? (string) $this->module;
    }

    public function supportTypeLabel(): string
    {
        return self::supportTypes()[$this->support_type] ?? (string) $this->support_type;
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? (string) $this->status;
    }
}
