<?php

use App\Modules\Inventory\Http\Controllers\AssetController;
use App\Modules\Inventory\Http\Controllers\CountController;
use App\Modules\Inventory\Http\Controllers\GoodsReceiptController;
use App\Modules\Inventory\Http\Controllers\ItemController;
use App\Modules\Inventory\Http\Controllers\MovementController;
use App\Modules\Inventory\Http\Controllers\ProcurementController;
use App\Modules\Inventory\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: inventory.view / create / edit / approve / reverse.
Route::middleware(['web', 'auth'])->prefix('inventaris')->group(function () {
    Route::middleware('can:inventory.view')->group(function () {
        Route::get('/', [ItemController::class, 'index'])->name('inventory.index');
        Route::get('/barang/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('inventory.items.show');
        Route::get('/pergerakan', [MovementController::class, 'index'])->name('inventory.movements.index');
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('inventory.settings');
        Route::get('/opname', [CountController::class, 'index'])->name('inventory.counts.index');
        Route::get('/opname/{count}', [CountController::class, 'show'])->whereNumber('count')->name('inventory.counts.show');
        Route::get('/aset', [AssetController::class, 'index'])->name('inventory.assets.index');
        Route::get('/barang-mitra', [GoodsReceiptController::class, 'index'])->name('inventory.partner_goods.index');
        Route::get('/pengadaan', [ProcurementController::class, 'index'])->name('inventory.procurement.index');
        Route::get('/pengadaan/{purchaseRequest}', [ProcurementController::class, 'show'])->whereNumber('purchaseRequest')->name('inventory.procurement.show');
    });

    Route::middleware('can:inventory.create')->group(function () {
        Route::get('/barang/buat', [ItemController::class, 'create'])->name('inventory.items.create');
        Route::post('/barang', [ItemController::class, 'store'])->name('inventory.items.store');
        Route::get('/pergerakan/buat', [MovementController::class, 'create'])->name('inventory.movements.create');
        Route::post('/pergerakan', [MovementController::class, 'store'])->name('inventory.movements.store');
        Route::get('/opname/buat', [CountController::class, 'create'])->name('inventory.counts.create');
        Route::post('/opname', [CountController::class, 'store'])->name('inventory.counts.store');
        Route::post('/opname/{count}/batalkan', [CountController::class, 'cancel'])->whereNumber('count')->name('inventory.counts.cancel');
        Route::post('/aset', [AssetController::class, 'store'])->name('inventory.assets.store');
        Route::post('/barang-mitra/{support}/terima', [GoodsReceiptController::class, 'receive'])->whereNumber('support')->name('inventory.partner_goods.receive');
        Route::get('/pengadaan/buat', [ProcurementController::class, 'create'])->name('inventory.procurement.create');
        Route::post('/pengadaan', [ProcurementController::class, 'store'])->name('inventory.procurement.store');
        Route::post('/pengadaan/{purchaseRequest}/batalkan', [ProcurementController::class, 'cancel'])->whereNumber('purchaseRequest')->name('inventory.procurement.cancel');
        Route::post('/pengadaan/{purchaseRequest}/pembelian', [ProcurementController::class, 'purchase'])->whereNumber('purchaseRequest')->name('inventory.procurement.purchase');
        Route::post('/pembelian/{purchase}/penerimaan', [ProcurementController::class, 'receive'])->whereNumber('purchase')->name('inventory.procurement.receive');
        Route::post('/aset/{asset}/pinjam', [AssetController::class, 'checkout'])->name('inventory.assets.checkout');
        Route::post('/peminjaman/{loan}/kembali', [AssetController::class, 'return'])->name('inventory.loans.return');
    });

    Route::middleware('can:inventory.edit')->group(function () {
        Route::patch('/barang/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('inventory.items.update');
        Route::post('/pengaturan/kategori', [SettingsController::class, 'storeCategory'])->name('inventory.categories.store');
        Route::patch('/pengaturan/kategori/{category}', [SettingsController::class, 'toggleCategory'])->name('inventory.categories.toggle');
        Route::post('/pengaturan/lokasi', [SettingsController::class, 'storeLocation'])->name('inventory.locations.store');
        Route::patch('/pengaturan/lokasi/{location}', [SettingsController::class, 'toggleLocation'])->name('inventory.locations.toggle');
        Route::post('/aset/{asset}/status', [AssetController::class, 'status'])->name('inventory.assets.status');
    });

    Route::post('/barang-mitra/penerimaan/{receipt}/batalkan', [GoodsReceiptController::class, 'cancel'])->whereNumber('receipt')
        ->middleware('can:inventory.reverse')->name('inventory.partner_goods.cancel');

    Route::post('/pengadaan/{purchaseRequest}/setujui', [ProcurementController::class, 'approve'])->whereNumber('purchaseRequest')
        ->middleware('can:inventory.approve')->name('inventory.procurement.approve');
    Route::post('/pengadaan/{purchaseRequest}/tolak', [ProcurementController::class, 'reject'])->whereNumber('purchaseRequest')
        ->middleware('can:inventory.approve')->name('inventory.procurement.reject');
    Route::post('/pembelian/{purchase}/batalkan', [ProcurementController::class, 'cancelPurchase'])->whereNumber('purchase')
        ->middleware('can:inventory.reverse')->name('inventory.procurement.purchase.cancel');
    Route::post('/penerimaan/{receipt}/batalkan', [ProcurementController::class, 'cancelReceipt'])->whereNumber('receipt')
        ->middleware('can:inventory.reverse')->name('inventory.procurement.receipt.cancel');

    Route::post('/opname/{count}/setujui', [CountController::class, 'approve'])->whereNumber('count')
        ->middleware('can:inventory.approve')->name('inventory.counts.approve');
    Route::post('/opname/{count}/tolak', [CountController::class, 'reject'])->whereNumber('count')
        ->middleware('can:inventory.approve')->name('inventory.counts.reject');

    Route::post('/pergerakan/{movement}/reversal', [MovementController::class, 'reverse'])
        ->middleware('can:inventory.reverse')->name('inventory.movements.reverse');
});
