<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ringkasan ringan untuk lonceng: jumlah belum dibaca, id terbesar, dan notifikasi belum dibaca terbaru.
 * Dipakai pengecekan berkala di browser/APK agar bunyi notifikasi tidak menunggu halaman dimuat ulang.
 */
class NotificationSummaryController
{
    public function show(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $base = UserNotification::where('user_id', $userId)->visible();

        $latest = (clone $base)->unread()->orderByDesc('id')->first();

        return response()->json([
            'unread' => UserNotification::unreadCountFor($userId),
            'max_id' => (int) ((clone $base)->max('id') ?? 0),
            'latest' => $latest ? [
                'id' => (int) $latest->id,
                'title' => (string) $latest->title,
                'category' => $latest->categoryLabel(),
                'url' => route('notifications.open', $latest->id),
            ] : null,
        ])->header('Cache-Control', 'no-store');
    }
}
