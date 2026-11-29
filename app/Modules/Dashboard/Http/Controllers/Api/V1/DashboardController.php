<?php

namespace App\Modules\Dashboard\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Notifications\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Dashboard untuk aplikasi: isi sama dengan web (DashboardService), tanpa tautan halaman web. */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('primaryRole');
        $data = $this->dashboard->build($user);

        return ApiResponse::ok([
            'user' => ['name' => $user->name ?: $user->username, 'primary_role' => $user->primaryRole?->name],
            'generated_at' => now()->toIso8601String(),
            'stats' => collect($data['stats'])->map(fn ($s) => ['label' => $s['label'], 'value' => $s['value'], 'hint' => $s['hint']])->values(),
            'tasks' => collect($data['tasks'])->map(fn ($t) => ['label' => $t['label'], 'count' => $t['count']])->values(),
            'charts' => $data['charts'],
            'low_stock' => $data['low_stock'] ? collect($data['low_stock'])->map(fn ($r) => ['name' => $r['name'], 'stock' => $r['stock'], 'min' => $r['min'], 'unit' => $r['unit']])->values() : [],
            'recent_scope' => $data['recent_scope'],
            'recent' => $data['recent']->map(fn ($l) => [
                'action' => str_replace(['.', '_'], ' ', (string) $l->action),
                'module' => $l->module,
                'created_at' => $l->created_at?->toIso8601String(),
            ])->values(),
            'unread_notifications' => $user->hasPermission('notifications.view') ? UserNotification::unreadCountFor($user->id) : 0,
        ]);
    }
}
