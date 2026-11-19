<?php

use App\Modules\Partnership\Http\Controllers\AgreementController;
use App\Modules\Partnership\Http\Controllers\PartnerController;
use App\Modules\Partnership\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: partnership.view / create / edit.
Route::middleware(['web', 'auth'])->prefix('kemitraan')->group(function () {
    Route::middleware('can:partnership.view')->group(function () {
        Route::get('/', [PartnerController::class, 'home'])->name('partnership.index');
        Route::get('/mitra', [PartnerController::class, 'index'])->name('partnership.partners.index');
        Route::get('/perjanjian', [AgreementController::class, 'index'])->name('partnership.partnerships.index');
        Route::get('/dukungan', [SupportController::class, 'index'])->name('partnership.supports.index');
    });

    Route::middleware('can:partnership.create')->group(function () {
        Route::get('/mitra/buat', [PartnerController::class, 'create'])->name('partnership.partners.create');
        Route::post('/mitra', [PartnerController::class, 'store'])->name('partnership.partners.store');
        Route::get('/perjanjian/buat', [AgreementController::class, 'create'])->name('partnership.partnerships.create');
        Route::post('/perjanjian', [AgreementController::class, 'store'])->name('partnership.partnerships.store');
        Route::get('/dukungan/buat', [SupportController::class, 'create'])->name('partnership.supports.create');
        Route::post('/dukungan', [SupportController::class, 'store'])->name('partnership.supports.store');
    });

    Route::middleware('can:partnership.edit')->group(function () {
        Route::get('/mitra/{partner}/ubah', [PartnerController::class, 'edit'])->name('partnership.partners.edit');
        Route::put('/mitra/{partner}', [PartnerController::class, 'update'])->name('partnership.partners.update');
        Route::get('/perjanjian/{partnership}/ubah', [AgreementController::class, 'edit'])->name('partnership.partnerships.edit');
        Route::put('/perjanjian/{partnership}', [AgreementController::class, 'update'])->name('partnership.partnerships.update');
        Route::post('/dukungan/{support}/batalkan', [SupportController::class, 'cancel'])->name('partnership.supports.cancel');
    });
});
