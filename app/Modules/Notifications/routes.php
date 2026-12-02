<?php

use App\Modules\Notifications\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Izin: notifications.view (semua role, hanya notifikasi miliknya) dan notifications.manage (kirim manual, log pengiriman).
Route::middleware(['web', 'auth'])->prefix('notifikasi')->group(function () {
    Route::middleware('can:notifications.manage')->group(function () {
        Route::get('/kirim', [NotificationController::class, 'broadcastForm'])->name('notifications.broadcast.form');
        Route::post('/kirim', [NotificationController::class, 'broadcast'])->name('notifications.broadcast');
        Route::get('/log', [NotificationController::class, 'logs'])->name('notifications.logs');
    });

    Route::middleware('can:notifications.view')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/preferensi', [NotificationController::class, 'preferences'])->name('notifications.preferences');
        Route::post('/preferensi', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');
        Route::post('/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read_all');
        Route::get('/ringkasan', [\App\Modules\Notifications\Http\Controllers\NotificationSummaryController::class, 'show'])
            ->middleware('throttle:90,1')->name('notifications.summary');
        Route::get('/{id}/buka', [NotificationController::class, 'open'])->whereNumber('id')->name('notifications.open');
        Route::post('/{id}/baca', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');
    });
});
