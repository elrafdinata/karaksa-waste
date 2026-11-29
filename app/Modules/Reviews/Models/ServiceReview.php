<?php

namespace App\Modules\Reviews\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'service_category', 'rating', 'comment', 'related_intake_id', 'status', 'hidden_reason',
    'moderated_by', 'moderated_at', 'follow_up_note', 'followed_up_by', 'followed_up_at', 'created_by',
])]
class ServiceReview extends Model
{
    public const PUBLISHED = 'published';

    public const HIDDEN = 'hidden';

    /** Nilai di bawah atau sama dengan ini dianggap perlu ditindaklanjuti. */
    public const LOW = 2;

    protected function casts(): array
    {
        return ['rating' => 'integer', 'moderated_at' => 'datetime', 'followed_up_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return [
            'bank_sampah' => __('Bank Sampah'),
            'pemilahan' => __('Penimbangan dan pemilahan'),
            'penjemputan' => __('Penjemputan'),
            'layanan_petugas' => __('Sikap dan pelayanan petugas'),
            'lainnya' => __('Lainnya'),
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->service_category] ?? $this->service_category;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function followUpBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'followed_up_by');
    }
}
