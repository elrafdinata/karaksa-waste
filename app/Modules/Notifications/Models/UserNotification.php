<?php

namespace App\Modules\Notifications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'category', 'priority', 'title', 'body', 'url', 'group_key', 'count',
    'source_type', 'source_id', 'available_at', 'expires_at', 'read_at',
])]
class UserNotification extends Model
{
    public const UPDATED_AT = null;

    public const INFO = 'info';

    public const WARNING = 'warning';

    public const CRITICAL = 'critical';

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'expires_at' => 'datetime', 'read_at' => 'datetime', 'count' => 'integer'];
    }

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return [
            'tickets' => __('Pengaduan'),
            'announcements' => __('Pengumuman'),
            'reviews' => __('Evaluasi layanan'),
            'waste_bank' => __('Bank Sampah'),
            'finance' => __('Keuangan'),
            'inventory' => __('Inventaris'),
            'system' => __('Sistem'),
        ];
    }

    /** @return array<string, string> */
    public static function priorityLabels(): array
    {
        return [self::INFO => __('Informasi'), self::WARNING => __('Peringatan'), self::CRITICAL => __('Kritis')];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    public function priorityLabel(): string
    {
        return self::priorityLabels()[$this->priority] ?? $this->priority;
    }

    /** Hanya jalur dalam aplikasi yang diikuti; tautan keluar diabaikan. */
    public function safeUrl(): ?string
    {
        $url = (string) $this->url;

        return ($url !== '' && str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\')) ? $url : null;
    }

    /** Sudah waktunya tampil dan belum kedaluwarsa. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('available_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public static function unreadCountFor(int $userId): int
    {
        return self::where('user_id', $userId)->visible()->unread()->count();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
