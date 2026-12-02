<?php

use App\Http\Support\ApiResponse;
use App\Modules\Dashboard\Http\Controllers\Api\V1\DashboardController as DashboardApiController;
use App\Modules\IdentityAccess\Http\Controllers\Api\V1\AuthController;
use App\Modules\IdentityAccess\Http\Middleware\ApiLocale;
use App\Modules\Notifications\Http\Controllers\Api\V1\NotificationController as NotificationApiController;
use Illuminate\Support\Facades\Route;

// Semua endpoint di sini otomatis berawalan /api. Versi 1 => /api/v1/...
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/ping', fn () => ApiResponse::ok([
        'app' => 'KARAKSA WASTE',
        'version' => 'v1',
        'time' => now()->toIso8601String(),
    ]))->middleware('throttle:60,1')->name('ping');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        // Hanya untuk token sementara hasil login yang wajib 2FA.
        Route::post('/auth/two-factor', [AuthController::class, 'verifyTwoFactor'])
            ->middleware('throttle:10,1')->name('auth.two-factor');
        Route::post('/auth/two-factor/resend', [AuthController::class, 'resendTwoFactor'])
            ->middleware('throttle:3,1')->name('auth.two-factor.resend');

        // Token penuh saja.
        Route::middleware(['api.access', 'throttle:120,1', ApiLocale::class])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::put('/auth/password', [AuthController::class, 'changePassword'])->name('auth.password');

            Route::get('/dashboard', DashboardApiController::class)->name('dashboard');
            Route::post('/auth/web-ticket', [\App\Modules\IdentityAccess\Http\Controllers\AppLoginController::class, 'issue'])->middleware('throttle:10,1')->name('auth.web-ticket');

            Route::get('/notifications', [NotificationApiController::class, 'index'])->name('notifications.index');
            Route::get('/notifications/unread-count', [NotificationApiController::class, 'unreadCount'])->name('notifications.unread');
            Route::post('/notifications/read-all', [NotificationApiController::class, 'readAll'])->name('notifications.read_all');
            Route::get('/notifications/preferences', [NotificationApiController::class, 'preferences'])->name('notifications.preferences');
            Route::put('/notifications/preferences', [NotificationApiController::class, 'updatePreferences'])->name('notifications.preferences.update');
            Route::post('/notifications/{id}/read', [NotificationApiController::class, 'read'])->whereNumber('id')->name('notifications.read');
        });
    });
});
