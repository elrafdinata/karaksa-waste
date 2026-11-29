<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id', 'title', 'body', 'target_scope', 'customer_category_id', 'priority', 'status',
    'publish_at', 'expires_at', 'withdrawn_at', 'withdrawn_by', 'withdraw_reason', 'created_by',
])]
class Announcement extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_WITHDRAWN = 'withdrawn';

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'expires_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public static function scopeLabels(): array
    {
        return ['all' => __('Semua'), 'staff' => __('Petugas'), 'customers' => __('Nasabah')];
    }

    /** @return array<string, string> */
    public static function priorityLabels(): array
    {
        return ['normal' => __('Biasa'), 'penting' => __('Penting'), 'mendesak' => __('Mendesak')];
    }

    /** @return array<string, string> */
    public static function phaseLabels(): array
    {
        return [
            'draft' => __('Draf'),
            'scheduled' => __('Terjadwal'),
            'active' => __('Tayang'),
            'expired' => __('Kedaluwarsa'),
            'withdrawn' => __('Ditarik'),
        ];
    }

    /** Tahap tayang dihitung dari status dan waktu; tidak butuh penjadwal (cron). */
    public function phase(): string
    {
        if ($this->status === self::STATUS_DRAFT) {
            return 'draft';
        }

        if ($this->status === self::STATUS_WITHDRAWN) {
            return 'withdrawn';
        }

        if ($this->publish_at && $this->publish_at->isFuture()) {
            return 'scheduled';
        }

        if ($this->expires_at && $this->expires_at->lte(now())) {
            return 'expired';
        }

        return 'active';
    }

    public function phaseLabel(): string
    {
        return self::phaseLabels()[$this->phase()] ?? $this->phase();
    }

    public function isActive(): bool
    {
        return $this->phase() === 'active';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('publish_at', '<=', now())
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AnnouncementCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function withdrawer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class, 'announcement_id')->orderBy('id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class, 'announcement_id');
    }
}
