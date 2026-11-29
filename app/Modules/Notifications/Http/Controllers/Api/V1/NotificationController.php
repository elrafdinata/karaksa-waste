<?php

namespace App\Modules\Notifications\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Notifikasi milik pengguna yang sedang masuk. Izin: notifications.view. */
class NotificationController extends Controller
{
    private function deny(Request $request): ?JsonResponse
    {
        return $request->user()->hasPermission('notifications.view')
            ? null
            : ApiResponse::error('Kamu tidak punya izin untuk melihat notifikasi.', 403, 'forbidden');
    }

    private function item(UserNotification $n): array
    {
        return [
            'id' => $n->id,
            'category' => $n->category,
            'category_label' => $n->categoryLabel(),
            'priority' => $n->priority,
            'priority_label' => $n->priorityLabel(),
            'title' => $n->title,
            'body' => $n->body,
            'count' => (int) $n->count,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
            'source_type' => $n->source_type,
            'source_id' => $n->source_id,
            'web_path' => $n->safeUrl(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        $query = UserNotification::where('user_id', $request->user()->id)->visible();

        $category = (string) $request->query('category', '');
        $priority = (string) $request->query('priority', '');
        $state = (string) $request->query('state', '');

        if (array_key_exists($category, UserNotification::categoryLabels())) {
            $query->where('category', $category);
        }

        if (array_key_exists($priority, UserNotification::priorityLabels())) {
            $query->where('priority', $priority);
        }

        if ($state === 'unread') {
            $query->whereNull('read_at');
        } elseif ($state === 'read') {
            $query->whereNotNull('read_at');
        }

        $perPage = max(5, min(50, (int) $request->query('per_page', 20)));
        $page = $query->orderByDesc('id')->paginate($perPage);

        return ApiResponse::ok([
            'items' => collect($page->items())->map(fn ($n) => $this->item($n))->values(),
            'meta' => [
                'page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total(),
                'unread' => UserNotification::unreadCountFor($request->user()->id),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        return ApiResponse::ok(['unread' => UserNotification::unreadCountFor($request->user()->id)]);
    }

    public function read(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        $n = UserNotification::where('user_id', $request->user()->id)->whereKey($id)->first();

        if (! $n) {
            return ApiResponse::error('Notifikasi tidak ditemukan.', 404, 'not_found');
        }

        if ($n->read_at === null) {
            $n->update(['read_at' => now()]);
        }

        return ApiResponse::ok(['unread' => UserNotification::unreadCountFor($request->user()->id)]);
    }

    public function readAll(Request $request): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        $query = UserNotification::where('user_id', $request->user()->id)->visible()->unread();
        $category = (string) $request->input('category', '');

        if (array_key_exists($category, UserNotification::categoryLabels())) {
            $query->where('category', $category);
        }

        $marked = $query->update(['read_at' => now()]);

        return ApiResponse::ok(['marked' => $marked, 'unread' => UserNotification::unreadCountFor($request->user()->id)]);
    }

    public function preferences(Request $request): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        $stored = NotificationPreference::where('user_id', $request->user()->id)->pluck('in_app', 'category');

        return ApiResponse::ok(collect(UserNotification::categoryLabels())->map(fn ($label, $code) => [
            'category' => $code, 'label' => $label, 'enabled' => (bool) ($stored[$code] ?? true),
        ])->values());
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        if ($denied = $this->deny($request)) {
            return $denied;
        }

        $data = $request->validate([
            'categories' => ['present', 'array'],
            'categories.*' => ['string'],
        ]);

        foreach (array_keys(UserNotification::categoryLabels()) as $category) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'category' => $category],
                ['in_app' => in_array($category, $data['categories'], true)],
            );
        }

        return $this->preferences($request);
    }
}
