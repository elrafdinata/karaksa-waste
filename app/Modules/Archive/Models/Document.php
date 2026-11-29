<?php

namespace App\Modules\Archive\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'document_code', 'category_id', 'title', 'document_date', 'description', 'access_scope',
    'current_version_id', 'uploaded_by', 'archived_at', 'archived_by', 'archive_reason',
])]
class Document extends Model
{
    public const SCOPE_STAFF = 'staff';

    public const SCOPE_RESTRICTED = 'restricted';

    protected function casts(): array
    {
        return ['document_date' => 'date', 'archived_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public static function scopeLabels(): array
    {
        return [
            self::SCOPE_STAFF => __('Semua staf yang berhak membuka arsip'),
            self::SCOPE_RESTRICTED => __('Terbatas: pengunggah dan pengelola arsip'),
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class, 'document_id')->orderByDesc('version_number');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DocumentLink::class, 'document_id')->orderBy('id');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Pengelola arsip (documents.manage) melihat semuanya. */
    public function canBeSeenBy(User $user): bool
    {
        if ($user->hasPermission('documents.manage')) {
            return true;
        }

        if (! $user->hasPermission('documents.view') || $this->isArchived()) {
            return false;
        }

        return $this->access_scope === self::SCOPE_STAFF || (int) $this->uploaded_by === (int) $user->id;
    }

    /** Mengubah data dan menambah versi: butuh izin edit, dan harus pengunggahnya atau pengelola arsip. */
    public function canBeChangedBy(User $user): bool
    {
        if ($this->isArchived() || ! $user->hasPermission('documents.edit')) {
            return false;
        }

        return $user->hasPermission('documents.manage') || (int) $this->uploaded_by === (int) $user->id;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('documents.manage')) {
            return $query;
        }

        return $query->whereNull('archived_at')->where(function (Builder $q) use ($user) {
            $q->where('access_scope', self::SCOPE_STAFF)->orWhere('uploaded_by', $user->id);
        });
    }
}
