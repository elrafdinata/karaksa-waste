<?php

namespace App\Modules\Help\Models;

use App\Models\User;
use App\Modules\IdentityAccess\Models\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id', 'type', 'title', 'summary', 'body', 'audience', 'video_url', 'tour_key',
    'status', 'sort_order', 'created_by', 'updated_by',
])]
class HelpArticle extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const TOUR = 'first_use';

    /** @var array<string, string>|null */
    private static ?array $roleNames = null;

    /** @return array<string, string> */
    public static function typeLabels(): array
    {
        return ['faq' => __('FAQ'), 'guide' => __('Panduan'), 'tutorial' => __('Tutorial langkah demi langkah')];
    }

    /** @return array<string, string> kode role => nama role */
    public static function roleNames(): array
    {
        return self::$roleNames ??= Role::orderBy('name')->pluck('name', 'code')->all();
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    public function audienceLabel(): string
    {
        return $this->audience === 'all' ? __('Semua pengguna') : (self::roleNames()[$this->audience] ?? $this->audience);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    /** Pengelola konten (help_center.manage) melihat semua; lainnya hanya yang terbit untuk rolenya. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('help_center.manage')) {
            return $query;
        }

        $codes = $user->roles()->pluck('code')->all();

        return $query->where('status', self::PUBLISHED)->whereIn('audience', array_merge(['all'], $codes));
    }

    public function canBeSeenBy(User $user): bool
    {
        return self::visibleTo($user)->whereKey($this->id)->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HelpCategory::class, 'category_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(HelpArticleStep::class, 'article_id')->orderBy('position');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
