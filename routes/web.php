<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WebLoginClosedController;
use Illuminate\Support\Facades\Route;

// Halaman depan publik: profil aplikasi + unduh APK. Login hanya lewat aplikasi Android.
Route::get('/', LandingController::class)->name('landing');
// Data langsung untuk halaman depan (agregat saja, tanpa data pribadi).
Route::get('/ringkasan-publik', [LandingController::class, 'summary'])->middleware('throttle:60,1')->name('landing.summary');

// Toko publik: stok lele & maggot real time (tanpa data pembeli); pesanan lewat WhatsApp.
Route::get('/toko', [ShopController::class, 'index'])->name('shop');
Route::get('/toko/stok', [ShopController::class, 'stock'])->middleware('throttle:60,1')->name('shop.stock');

// Nama rute 'login' dipertahankan (dipakai pengalihan otomatis), tetapi tidak ada form login web.
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebLoginClosedController::class, 'show'])->name('login');
    Route::post('/login', [WebLoginClosedController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Modules\IdentityAccess\Http\Controllers\LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', \App\Modules\Dashboard\Http\Controllers\DashboardController::class)->name('dashboard');
});
