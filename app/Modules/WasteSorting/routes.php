<?php

use App\Modules\WasteSorting\Http\Controllers\IntakeController;
use App\Modules\WasteSorting\Http\Controllers\WasteRateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    // ---- Tarif dan kategori sampah (izin waste_bank.*) ----
    Route::get('/waste-rates', [WasteRateController::class, 'index'])
        ->middleware('can:waste_bank.view')
        ->name('waste-rates.index');

    Route::get('/waste-rates/{category}', [WasteRateController::class, 'show'])
        ->middleware('can:waste_bank.view')
        ->name('waste-rates.show');

    Route::middleware('can:waste_bank.edit')->group(function () {
        Route::post('/waste-rates/{category}', [WasteRateController::class, 'store'])->name('waste-rates.store');
        Route::post('/waste-rates/{category}/rates/{rate}/discard', [WasteRateController::class, 'discard'])->name('waste-rates.discard');
        Route::get('/waste-categories/create', [WasteRateController::class, 'createCategory'])->name('waste-categories.create');
        Route::post('/waste-categories', [WasteRateController::class, 'storeCategory'])->name('waste-categories.store');
        Route::get('/waste-categories/{category}/edit', [WasteRateController::class, 'editCategory'])->name('waste-categories.edit');
        Route::put('/waste-categories/{category}', [WasteRateController::class, 'updateCategory'])->name('waste-categories.update');
    });

    Route::post('/waste-rates/{category}/rates/{rate}/approve', [WasteRateController::class, 'approve'])
        ->middleware('can:waste_bank.approve')
        ->name('waste-rates.approve');

    // ---- Intake pemilahan (izin sorting.*) ----
    Route::get('/sorting', [IntakeController::class, 'index'])
        ->middleware('can:sorting.view')
        ->name('sorting.index');

    Route::middleware('can:sorting.create')->group(function () {
        Route::get('/sorting/create', [IntakeController::class, 'create'])->name('sorting.create');
        Route::post('/sorting', [IntakeController::class, 'store'])->name('sorting.store');
    });

    Route::get('/sorting/{intake}', [IntakeController::class, 'show'])
        ->middleware('can:sorting.view')
        ->name('sorting.show');

    Route::middleware('can:sorting.edit')->group(function () {
        Route::get('/sorting/{intake}/edit', [IntakeController::class, 'edit'])->name('sorting.edit');
        Route::put('/sorting/{intake}', [IntakeController::class, 'update'])->name('sorting.update');
        Route::post('/sorting/{intake}/confirm', [IntakeController::class, 'confirm'])->name('sorting.confirm');
    });

    Route::post('/sorting/{intake}/cancel', [IntakeController::class, 'cancel'])
        ->middleware('can:sorting.reverse')
        ->name('sorting.cancel');
});
