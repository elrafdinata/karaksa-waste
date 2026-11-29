<?php

use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Izin: reviews.view (statistik dan daftar), reviews.create (catat ulasan), reviews.manage (sembunyikan, tindak lanjut).
Route::middleware(['web', 'auth'])->prefix('evaluasi')->group(function () {
    Route::middleware('can:reviews.create')->group(function () {
        Route::get('/buat', [ReviewController::class, 'create'])->name('reviews.create');
        Route::post('/', [ReviewController::class, 'store'])->name('reviews.store');
    });

    Route::middleware('can:reviews.manage')->group(function () {
        Route::post('/{review}/sembunyikan', [ReviewController::class, 'hide'])->whereNumber('review')->name('reviews.hide');
        Route::post('/{review}/tampilkan', [ReviewController::class, 'restore'])->whereNumber('review')->name('reviews.restore');
        Route::post('/{review}/tindak-lanjut', [ReviewController::class, 'followUp'])->whereNumber('review')->name('reviews.followup');
    });

    Route::middleware('can:reviews.view')->get('/', [ReviewController::class, 'index'])->name('reviews.index');
});
