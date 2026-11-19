<?php

use App\Modules\Catfish\Http\Controllers\FishSaleController;
use App\Modules\Catfish\Http\Controllers\PondController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: catfish.view / create / edit / reverse.
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/lele/kolam', [PondController::class, 'index'])
        ->middleware('can:catfish.view')
        ->name('catfish.ponds.index');

    Route::get('/lele/penjualan', [FishSaleController::class, 'index'])
        ->middleware('can:catfish.view')
        ->name('catfish.sales.index');

    Route::middleware('can:catfish.create')->group(function () {
        Route::get('/lele/penjualan/buat', [FishSaleController::class, 'create'])->name('catfish.sales.create');
        Route::post('/lele/penjualan', [FishSaleController::class, 'store'])->name('catfish.sales.store');
        Route::get('/lele/kolam/buat', [PondController::class, 'create'])->name('catfish.ponds.create');
        Route::post('/lele/kolam', [PondController::class, 'store'])->name('catfish.ponds.store');
        Route::post('/lele/kolam/{pond}/tebar', [PondController::class, 'stock'])->name('catfish.ponds.stock');
        Route::post('/lele/kolam/{pond}/observasi', [PondController::class, 'observe'])->name('catfish.ponds.observe');
        Route::post('/lele/kolam/{pond}/kematian', [PondController::class, 'mortality'])->name('catfish.ponds.mortality');
        Route::post('/lele/kolam/{pond}/panen', [PondController::class, 'harvest'])->name('catfish.ponds.harvest');
    });

    Route::get('/lele/kolam/{pond}', [PondController::class, 'show'])
        ->middleware('can:catfish.view')
        ->name('catfish.ponds.show');

    Route::middleware('can:catfish.edit')->group(function () {
        Route::get('/lele/kolam/{pond}/ubah', [PondController::class, 'edit'])->name('catfish.ponds.edit');
        Route::put('/lele/kolam/{pond}', [PondController::class, 'update'])->name('catfish.ponds.update');
    });

    Route::middleware('can:catfish.reverse')->group(function () {
        Route::post('/lele/penjualan/{sale}/reversal', [FishSaleController::class, 'reverse'])->name('catfish.sales.reverse');
        Route::post('/lele/kolam/{pond}/tebar/{stocking}/reversal', [PondController::class, 'reverseStocking'])->name('catfish.stockings.reverse');
        Route::post('/lele/kolam/{pond}/kematian/{mortality}/reversal', [PondController::class, 'reverseMortality'])->name('catfish.mortalities.reverse');
        Route::post('/lele/kolam/{pond}/panen/{harvest}/reversal', [PondController::class, 'reverseHarvest'])->name('catfish.harvests.reverse');
    });
});
