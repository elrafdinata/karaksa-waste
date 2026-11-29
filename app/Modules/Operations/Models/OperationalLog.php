<?php

namespace App\Modules\Operations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'activity_code', 'module', 'activity_at', 'activity', 'pic_id', 'description', 'result', 'issues',
    'status', 'ref_type', 'ref_id', 'ref_label', 'created_by',
])]
class OperationalLog extends Model
{
    public const STATUS_ONGOING = 'berjalan';

    public const STATUS_DONE = 'selesai';

    public const STATUS_ISSUE = 'terkendala';

    /** Petugas lapangan boleh mengoreksi catatannya sendiri selama jam ini. */
    public const OWN_EDIT_HOURS = 24;

    protected function casts(): array
    {
        return ['activity_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_ONGOING => __('Berjalan'),
            self::STATUS_DONE => __('Selesai'),
            self::STATUS_ISSUE => __('Terkendala'),
        ];
    }

    /** @return array<string, string> */
    public static function moduleLabels(): array
    {
        return [
            'sorting' => __('Pemilahan'),
            'waste_bank' => __('Bank Sampah'),
            'maggot' => __('Maggot'),
            'catfish' => __('Budidaya Lele'),
            'residue' => __('Residu'),
            'finance' => __('Keuangan'),
            'partnership' => __('Kemitraan'),
            'inventory' => __('Inventaris'),
            'general' => __('Umum'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function moduleLabel(): string
    {
        return self::moduleLabels()[$this->module] ?? $this->module;
    }

    /** Pemegang izin edit kapan saja; pembuat atau PIC hanya dalam 24 jam sejak dibuat. */
    public function canBeChangedBy(User $user): bool
    {
        if ($user->hasPermission('daily_logs.edit')) {
            return true;
        }

        if (! $user->hasPermission('daily_logs.create')) {
            return false;
        }

        $own = (int) $this->created_by === (int) $user->id || (int) $this->pic_id === (int) $user->id;

        return $own && $this->created_at !== null && $this->created_at->gt(now()->subHours(self::OWN_EDIT_HOURS));
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OperationalLogAttachment::class, 'log_id')->orderBy('id');
    }
}
