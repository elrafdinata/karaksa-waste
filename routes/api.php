<?php

use App\Http\Support\ApiResponse;
use App\Modules\IdentityAccess\Http\Controllers\Api\V1\AuthController;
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
        Route::middleware(['api.access', 'throttle:120,1'])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::put('/auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
        });
    });
});
