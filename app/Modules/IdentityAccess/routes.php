<?php

use App\Modules\IdentityAccess\Http\Controllers\LocaleController;
use App\Modules\IdentityAccess\Http\Controllers\PasswordController;
use App\Modules\IdentityAccess\Http\Controllers\PasswordResetController;
use App\Modules\IdentityAccess\Http\Controllers\SessionController;
use App\Modules\IdentityAccess\Http\Controllers\TwoFactorController;
use App\Modules\IdentityAccess\Http\Controllers\UserController;
use App\Modules\IdentityAccess\Http\Controllers\WelcomeController;
use App\Modules\SystemAdministration\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'update'])->middleware(['web', 'throttle:30,1'])->name('locale.update');

Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.reset.store');
});

// Sambutan sesudah login (hanya untuk yang sudah masuk; tujuan ditentukan server).
Route::middleware(['web', 'auth'])->get('/selamat-datang', [WelcomeController::class, 'show'])->name('welcome');

Route::middleware(['web', 'auth'])->prefix('two-factor')->name('two-factor.')->group(function () {
    Route::get('/', [TwoFactorController::class, 'show'])->name('show');
    Route::post('/', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
    Route::post('/resend', [TwoFactorController::class, 'resend'])->name('resend');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::post('/session/keep-alive', fn () => response()->noContent())->name('session.keep-alive');

    Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::delete('/sessions', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
    Route::delete('/sessions/{ref}', [SessionController::class, 'destroy'])
        ->where('ref', '[a-f0-9]{64}')
        ->name('sessions.destroy');
});

Route::middleware(['web', 'auth'])->prefix('users')->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->middleware('can:users.view')->name('index');
    Route::get('/create', [UserController::class, 'create'])->middleware('can:users.create')->name('create');
    Route::post('/', [UserController::class, 'store'])->middleware('can:users.create')->name('store');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('can:users.edit')->name('edit');
    Route::put('/{user}', [UserController::class, 'update'])->middleware('can:users.edit')->name('update');
    Route::patch('/{user}/status', [UserController::class, 'status'])->middleware('can:users.manage')->name('status');
});

// Log Audit (baca-saja). Berada di sini sementara karena SystemAdministration
// belum punya ServiceProvider sendiri; boleh dipindah nanti tanpa mengubah URL.
Route::middleware(['web', 'auth', 'can:audit.view'])->get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

// Masuk otomatis dari aplikasi Android (tiket sekali pakai, 60 detik).
Route::get('/app-login', [\App\Modules\IdentityAccess\Http\Controllers\AppLoginController::class, 'consume'])->middleware(['web', 'throttle:20,1'])->name('app.login');

// Versi APK terbaru (publik, hanya-baca) untuk pemberitahuan pembaruan di aplikasi.
Route::get('/api/v1/app/version', \App\Modules\IdentityAccess\Http\Controllers\AppVersionController::class)
    ->middleware('throttle:60,1')->name('app.version');

// Lupa password dari aplikasi Android: kode 6 digit lewat email (publik, dibatasi throttle).
Route::prefix('api/v1/auth/forgot')->group(function () {
    Route::post('/', [\App\Modules\IdentityAccess\Http\Controllers\Api\V1\PasswordResetController::class, 'forgot'])->middleware('throttle:5,1')->name('api.v1.auth.forgot');
    Route::post('/verify', [\App\Modules\IdentityAccess\Http\Controllers\Api\V1\PasswordResetController::class, 'verify'])->middleware('throttle:10,1')->name('api.v1.auth.forgot.verify');
    Route::post('/reset', [\App\Modules\IdentityAccess\Http\Controllers\Api\V1\PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('api.v1.auth.forgot.reset');
});
