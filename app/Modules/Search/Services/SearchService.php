<?php

namespace App\Modules\Search\Services;

use App\Models\User;
use App\Modules\Archive\Models\Document;
use App\Modules\Facilities\Models\FacilityLocation;
use App\Modules\Help\Models\HelpArticle;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Operations\Models\Announcement;
use App\Modules\Operations\Models\OperationalLog;
use App\Modules\Partnership\Models\Partner;
use App\Modules\Tickets\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

/**
 * Pencarian lintas modul. Hasil selalu mengikuti hak akses pengguna:
 * hanya data yang memang boleh dilihatnya yang dicari.
 */
class SearchService
{
    public const MIN_LENGTH = 2;
    public const PER_GROUP = 8;

    public static function groupLabels(): array
    {
        return [
            'tickets' => __('Pengaduan'), 'documents' => __('Arsip Digital'), 'announcements' => __('Pengumuman'),
            'logs' => __('Log Harian'), 'help' => __('Pusat Bantuan'), 'facilities' => __('Peta Fasilitas'),
            'inventory' => __('Barang'), 'customers' => __('Pelanggan'), 'partners' => __('Mitra'),
        ];
    }

    /** @return array<string, array{label:string, items:array<int,array{title:string,meta:string,url:string}>}> */
    public function search(User $user, string $term, ?string $group = null, ?string $from = null, ?string $to = null): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        $like = '%'.addcslashes($term, '\\%_').'%';
        $dateFrom = $this->date($from, false);
        $dateTo = $this->date($to, true);
        $dated = $dateFrom !== null || $dateTo !== null;
        $labels = self::groupLabels();
        $out = [];

        foreach ($labels as $key => $label) {
            if ($group && $group !== $key) {
                continue;
            }

            $items = $this->{'find'.ucfirst($key)}($user, $like, $dateFrom, $dateTo, $dated);

            if ($items !== []) {
                $out[$key] = ['label' => $label, 'items' => $items];
            }
        }

        return $out;
    }

    /** Saran singkat untuk isian otomatis: judul teratas dari semua kelompok. */
    public function suggest(User $user, string $term): array
    {
        $titles = [];

        foreach ($this->search($user, $term) as $group) {
            foreach (array_slice($group['items'], 0, 2) as $item) {
                $titles[] = ['title' => $item['title'], 'group' => $group['label'], 'url' => $item['url']];
            }
        }

        return array_slice($titles, 0, 8);
    }

    private function date(?string $value, bool $end): ?Carbon
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $d = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $end ? $d->endOfDay() : $d->startOfDay();
    }

    private function range(Builder $q, string $column, ?Carbon $from, ?Carbon $to): Builder
    {
        if ($from) {
            $q->where($column, '>=', $from);
        }

        if ($to) {
            $q->where($column, '<=', $to);
        }

        return $q;
    }

    private function map($rows, callable $fn): array
    {
        return $rows->map($fn)->values()->all();
    }

    private function findTickets(User $user, string $like, ?Carbon $f, ?Carbon $t): array
    {
        if (! $user->hasPermission('tickets.view')) {
            return [];
        }

        $q = Ticket::visibleTo($user)->where(function ($w) use ($like) {
            $w->where('ticket_code', 'like', $like)->orWhere('subject', 'like', $like)->orWhere('description', 'like', $like);
        });

        return $this->map($this->range($q, 'created_at', $f, $t)->orderByDesc('id')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->ticket_code.' — '.$r->subject, 'meta' => $r->created_at?->format('d/m/Y'), 'url' => route('tickets.show', $r->id),
        ]);
    }

    private function findDocuments(User $user, string $like, ?Carbon $f, ?Carbon $t): array
    {
        if (! $user->hasPermission('documents.view')) {
            return [];
        }

        $q = Document::visibleTo($user)->where(function ($w) use ($like) {
            $w->where('document_code', 'like', $like)->orWhere('title', 'like', $like)->orWhere('description', 'like', $like);
        });

        return $this->map($this->range($q, 'document_date', $f, $t)->orderByDesc('id')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->document_code.' — '.$r->title, 'meta' => $r->document_date?->format('d/m/Y'), 'url' => route('archive.show', $r->id),
        ]);
    }

    private function findAnnouncements(User $user, string $like, ?Carbon $f, ?Carbon $t): array
    {
        if (! $user->hasPermission('announcements.view')) {
            return [];
        }

        $q = Announcement::query();

        if (! $user->hasPermission('announcements.manage')) {
            $q->active();
        }

        $q->where(function ($w) use ($like) {
            $w->where('title', 'like', $like)->orWhere('body', 'like', $like);
        });

        return $this->map($this->range($q, 'publish_at', $f, $t)->orderByDesc('id')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->title, 'meta' => $r->publish_at?->format('d/m/Y'), 'url' => route('announcements.show', $r->id),
        ]);
    }

    private function findLogs(User $user, string $like, ?Carbon $f, ?Carbon $t): array
    {
        if (! $user->hasPermission('daily_logs.view')) {
            return [];
        }

        $q = OperationalLog::where(function ($w) use ($like) {
            $w->where('activity_code', 'like', $like)->orWhere('activity', 'like', $like)->orWhere('description', 'like', $like)->orWhere('issues', 'like', $like);
        });

        return $this->map($this->range($q, 'activity_at', $f, $t)->orderByDesc('id')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->activity_code.' — '.$r->activity, 'meta' => $r->activity_at?->format('d/m/Y'), 'url' => route('oplog.show', $r->id),
        ]);
    }

    private function findHelp(User $user, string $like, ?Carbon $f, ?Carbon $t, bool $dated): array
    {
        if ($dated || ! $user->hasPermission('help_center.view')) {
            return [];
        }

        $q = HelpArticle::visibleTo($user)->where(function ($w) use ($like) {
            $w->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('body', 'like', $like);
        });

        return $this->map($q->orderBy('title')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->title, 'meta' => (string) $r->summary, 'url' => route('help.show', $r->id),
        ]);
    }

    private function findFacilities(User $user, string $like, ?Carbon $f, ?Carbon $t, bool $dated): array
    {
        if ($dated || ! $user->hasPermission('facilities_map.view')) {
            return [];
        }

        $q = FacilityLocation::where('is_active', true)->where(function ($w) use ($like) {
            $w->where('name', 'like', $like)->orWhere('address', 'like', $like)->orWhere('description', 'like', $like);
        });

        return $this->map($q->orderBy('name')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->name, 'meta' => (string) $r->address, 'url' => route('facilities.index'),
        ]);
    }

    private function findInventory(User $user, string $like, ?Carbon $f, ?Carbon $t, bool $dated): array
    {
        if ($dated || ! $user->hasPermission('inventory.view') || ! Route::has('inventory.items.show')) {
            return [];
        }

        $q = InventoryItem::where(function ($w) use ($like) {
            $w->where('item_code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('description', 'like', $like);
        });

        return $this->map($q->orderBy('name')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->item_code.' — '.$r->name, 'meta' => (string) $r->unit, 'url' => route('inventory.items.show', $r->id),
        ]);
    }

    private function findCustomers(User $user, string $like, ?Carbon $f, ?Carbon $t, bool $dated): array
    {
        if ($dated || ! $user->hasPermission('customers.view') || ! Route::has('customers.index')) {
            return [];
        }

        $q = \App\Modules\Customer\Models\Customer::where(function ($w) use ($like) {
            $w->where('member_code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('phone', 'like', $like);
        });

        return $this->map($q->orderBy('name')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->member_code.' — '.$r->name, 'meta' => (string) $r->phone, 'url' => route('customers.index', ['q' => $r->member_code]),
        ]);
    }

    private function findPartners(User $user, string $like, ?Carbon $f, ?Carbon $t, bool $dated): array
    {
        if ($dated || ! $user->hasPermission('partnership.view') || ! Route::has('partnership.index')) {
            return [];
        }

        $q = Partner::where(function ($w) use ($like) {
            $w->where('partner_code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('pic_name', 'like', $like);
        });

        return $this->map($q->orderBy('name')->limit(self::PER_GROUP)->get(), fn ($r) => [
            'title' => $r->partner_code.' — '.$r->name, 'meta' => (string) $r->pic_name, 'url' => route('partnership.index'),
        ]);
    }
}
