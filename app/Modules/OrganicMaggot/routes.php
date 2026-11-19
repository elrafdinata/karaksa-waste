<?php

use App\Modules\OrganicMaggot\Http\Controllers\BatchController;
use App\Modules\OrganicMaggot\Http\Controllers\MaggotController;
use App\Modules\OrganicMaggot\Http\Controllers\RedemptionController;
use App\Modules\OrganicMaggot\Http\Controllers\RuleController;
use App\Modules\OrganicMaggot\Http\Controllers\SaleController;
use App\Modules\OrganicMaggot\Http\Controllers\StockOutController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: maggot.view / edit / approve / reverse.
Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('can:maggot.view')->group(function () {
        Route::get('/maggot/intake', [MaggotController::class, 'intakes'])->name('maggot.intakes.index');
        Route::get('/maggot/aturan', [RuleController::class, 'index'])->name('maggot.rules.index');
        Route::get('/maggot/aturan/{category}', [RuleController::class, 'show'])->name('maggot.rules.show');
        Route::get('/maggot/saldo', [MaggotController::class, 'balances'])->name('maggot.balances.index');
        Route::get('/maggot/saldo/{customer}', [MaggotController::class, 'ledger'])->name('maggot.balances.show');
        Route::get('/maggot/batch', [BatchController::class, 'index'])->name('maggot.batches.index');
        Route::get('/maggot/stok', [BatchController::class, 'stock'])->name('maggot.stock.index');
        Route::get('/maggot/penebusan', [RedemptionController::class, 'index'])->name('maggot.redemptions.index');
        Route::get('/maggot/penjualan', [SaleController::class, 'index'])->name('maggot.sales.index');
        Route::get('/maggot/pemakaian', [StockOutController::class, 'index'])->name('maggot.stockouts.index');
    });

    Route::middleware('can:maggot.create')->group(function () {
        Route::get('/maggot/batch/buat', [BatchController::class, 'create'])->name('maggot.batches.create');
        Route::post('/maggot/batch', [BatchController::class, 'store'])->name('maggot.batches.store');
        Route::post('/maggot/batch/{batch}/panen', [BatchController::class, 'harvest'])->name('maggot.batches.harvest');
        Route::get('/maggot/penebusan/buat', [RedemptionController::class, 'create'])->name('maggot.redemptions.create');
        Route::post('/maggot/penebusan', [RedemptionController::class, 'store'])->name('maggot.redemptions.store');
        Route::get('/maggot/penjualan/buat', [SaleController::class, 'create'])->name('maggot.sales.create');
        Route::post('/maggot/penjualan', [SaleController::class, 'store'])->name('maggot.sales.store');
        Route::get('/maggot/pemakaian/buat', [StockOutController::class, 'create'])->name('maggot.stockouts.create');
        Route::post('/maggot/pemakaian', [StockOutController::class, 'store'])->name('maggot.stockouts.store');
    });

    Route::post('/maggot/penebusan/{redemption}/reversal', [RedemptionController::class, 'reverse'])
        ->middleware('can:maggot.reverse')
        ->name('maggot.redemptions.reverse');

    Route::post('/maggot/penjualan/{sale}/reversal', [SaleController::class, 'reverse'])
        ->middleware('can:maggot.reverse')
        ->name('maggot.sales.reverse');

    Route::post('/maggot/pemakaian/{stockOut}/reversal', [StockOutController::class, 'reverse'])
        ->middleware('can:maggot.reverse')
        ->name('maggot.stockouts.reverse');


    Route::get('/maggot/batch/{batch}', [BatchController::class, 'show'])
        ->middleware('can:maggot.view')
        ->name('maggot.batches.show');

    Route::post('/maggot/batch/{batch}/tutup', [BatchController::class, 'close'])
        ->middleware('can:maggot.edit')
        ->name('maggot.batches.close');

    Route::post('/maggot/batch/{batch}/panen/{harvest}/reversal', [BatchController::class, 'reverseHarvest'])
        ->middleware('can:maggot.reverse')
        ->name('maggot.batches.harvests.reverse');

    Route::middleware('can:maggot.edit')->group(function () {
        Route::post('/maggot/intake/{organic}/konfirmasi', [MaggotController::class, 'confirm'])->name('maggot.intakes.confirm');
        Route::post('/maggot/intake/{organic}/tolak', [MaggotController::class, 'reject'])->name('maggot.intakes.reject');
        Route::post('/maggot/aturan/{category}', [RuleController::class, 'store'])->name('maggot.rules.store');
        Route::post('/maggot/aturan/{category}/draft/{rule}/batalkan', [RuleController::class, 'discard'])->name('maggot.rules.discard');
    });

    Route::post('/maggot/intake/{organic}/reversal', [MaggotController::class, 'reverse'])
        ->middleware('can:maggot.reverse')
        ->name('maggot.intakes.reverse');

    Route::post('/maggot/aturan/{category}/draft/{rule}/setujui', [RuleController::class, 'approve'])
        ->middleware('can:maggot.approve')
        ->name('maggot.rules.approve');
});
