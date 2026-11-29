<?php

namespace App\Modules\Tickets\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Help\Models\HelpArticle;
use App\Modules\Operations\Models\OperationalLog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ticket_code', 'customer_id', 'reporter_name', 'category', 'module', 'subject', 'description',
    'status', 'assigned_to', 'resolution', 'reject_reason', 'closed_at', 'created_by',
])]
class Ticket extends Model
{
    public const NEW = 'baru';

    public const IN_PROGRESS = 'diproses';

    public const WAITING = 'menunggu_informasi';

    public const DONE = 'selesai';

    public const REJECTED = 'ditolak';

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::NEW => __('Baru'),
            self::IN_PROGRESS => __('Diproses'),
            self::WAITING => __('Menunggu informasi'),
            self::DONE => __('Selesai'),
            self::REJECTED => __('Ditolak'),
        ];
    }

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return [
            'layanan' => __('Layanan dan penjemputan'),
            'saldo' => __('Saldo dan penarikan'),
            'penimbangan' => __('Penimbangan dan pemilahan'),
            'aplikasi' => __('Bantuan aplikasi'),
            'saran' => __('Saran dan masukan'),
            'lainnya' => __('Lainnya'),
        ];
    }

    /** @return array<string, string> */
    public static function moduleLabels(): array
    {
        return OperationalLog::moduleLabels();
    }

    /**
     * Perpindahan status yang diizinkan. Tiket selesai atau ditolak hanya dibuka kembali oleh pengelola.
     *
     * @return array<string, list<string>>
     */
    public static function transitions(): array
    {
        return [
            self::NEW => [self::IN_PROGRESS, self::DONE, self::REJECTED],
            self::IN_PROGRESS => [self::WAITING, self::DONE, self::REJECTED],
            self::WAITING => [self::IN_PROGRESS, self::DONE, self::REJECTED],
            self::DONE => [],
            self::REJECTED => [],
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    public function moduleLabel(): string
    {
        return self::moduleLabels()[$this->module] ?? $this->module;
    }

    public function isClosed(): bool
    {
        return in_array($this->status, [self::DONE, self::REJECTED], true);
    }

    /** @return list<string> modul yang boleh dilihat user lewat izin modulnya (view) */
    private static function modulesFor(User $user): array
    {
        return collect(array_keys(self::moduleLabels()))
            ->reject(fn (string $m) => $m === 'general')
            ->filter(fn (string $m) => $user->hasPermission($m.'.view'))
            ->values()
            ->all();
    }

    /**
     * Pengelola melihat semua. Petugas melihat tiket yang ditugaskan atau dibuatnya,
     * dan tiket pada modul yang izin lihatnya ia miliki.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('tickets.manage')) {
            return $query;
        }

        if (! $user->hasPermission('tickets.view')) {
            return $query->whereRaw('1 = 0');
        }

        $modules = self::modulesFor($user);

        return $query->where(function (Builder $w) use ($user, $modules) {
            $w->where('assigned_to', $user->id)->orWhere('created_by', $user->id);

            if ($modules !== []) {
                $w->orWhereIn('module', $modules);
            }
        });
    }

    public function canBeSeenBy(User $user): bool
    {
        return self::visibleTo($user)->whereKey($this->id)->exists();
    }

    /** Membalas dan mengubah status: izin edit, tiket terlihat, dan (belum ditugaskan, atau penugasnya, atau pengelola). */
    public function canBeWorkedOnBy(User $user): bool
    {
        if (! $user->hasPermission('tickets.edit') || ! $this->canBeSeenBy($user)) {
            return false;
        }

        return $user->hasPermission('tickets.manage') || $this->assigned_to === null || (int) $this->assigned_to === (int) $user->id;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'ticket_id')->orderBy('id');
    }

    public function helpArticles(): BelongsToMany
    {
        return $this->belongsToMany(HelpArticle::class, 'ticket_help_articles', 'ticket_id', 'article_id')->withPivot('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class, 'ticket_id')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class, 'ticket_id')->orderBy('id');
    }
}
