<?php

use App\Modules\Finance\Http\Controllers\FinanceController;
use App\Modules\Finance\Http\Controllers\FundController;
use App\Modules\Finance\Http\Controllers\PeriodController;
use App\Modules\Finance\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: finance.view / create / edit / approve / reject / reverse.
Route::middleware(['web', 'auth'])->prefix('keuangan')->group(function () {
    Route::middleware('can:finance.view')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('finance.index');
        Route::get('/transaksi', [TransactionController::class, 'index'])->name('finance.transactions.index');
        Route::get('/buku-kas', [FinanceController::class, 'ledger'])->name('finance.ledger');
        Route::get('/belum-dicatat', [TransactionController::class, 'unrecorded'])->name('finance.unrecorded');
        Route::get('/pengaturan', [FinanceController::class, 'settings'])->name('finance.settings');
        Route::get('/dana', [FundController::class, 'index'])->name('finance.funds.index');
        Route::get('/dana/{source}', [FundController::class, 'show'])->whereNumber('source')->name('finance.funds.show');
        Route::get('/periode', [PeriodController::class, 'index'])->name('finance.periods.index');
        Route::get('/rekonsiliasi', [PeriodController::class, 'reconciliation'])->name('finance.reconciliation');
    });

    Route::middleware('can:finance.create')->group(function () {
        Route::get('/dana/buat', [FundController::class, 'create'])->name('finance.funds.create');
        Route::post('/dana', [FundController::class, 'store'])->name('finance.funds.store');
        Route::post('/dana/{source}/batalkan', [FundController::class, 'cancel'])->whereNumber('source')->name('finance.funds.cancel');
        Route::post('/dana/{source}/alokasi', [FundController::class, 'allocate'])->whereNumber('source')->name('finance.funds.allocations.store');
        Route::post('/dana/{source}/mutasi', [FundController::class, 'requestTransfer'])->whereNumber('source')->name('finance.funds.transfers.store');
        Route::post('/alokasi/{allocation}/batalkan', [FundController::class, 'cancelAllocation'])->name('finance.funds.allocations.cancel');
        Route::post('/alokasi/{allocation}/pakai', [FundController::class, 'useFund'])->name('finance.funds.usages.store');
        Route::post('/mutasi/{transfer}/batalkan', [FundController::class, 'cancelTransfer'])->name('finance.funds.transfers.cancel');
        Route::get('/transaksi/buat', [TransactionController::class, 'create'])->name('finance.transactions.create');
        Route::post('/transaksi', [TransactionController::class, 'store'])->name('finance.transactions.store');
        Route::post('/transaksi/{transaction}/batalkan', [TransactionController::class, 'cancel'])->name('finance.transactions.cancel');
        Route::post('/belum-dicatat', [TransactionController::class, 'record'])->name('finance.links.store');
    });

    Route::post('/mutasi/{transfer}/setujui', [FundController::class, 'approveTransfer'])
        ->middleware('can:finance.approve')->name('finance.funds.transfers.approve');

    Route::post('/mutasi/{transfer}/tolak', [FundController::class, 'rejectTransfer'])
        ->middleware('can:finance.reject')->name('finance.funds.transfers.reject');

    Route::post('/penggunaan/{usage}/reversal', [FundController::class, 'reverseUsage'])
        ->middleware('can:finance.reverse')->name('finance.funds.usages.reverse');

    Route::post('/transaksi/{transaction}/setujui', [TransactionController::class, 'approve'])
        ->middleware('can:finance.approve')->name('finance.transactions.approve');

    Route::post('/transaksi/{transaction}/tolak', [TransactionController::class, 'reject'])
        ->middleware('can:finance.reject')->name('finance.transactions.reject');

    Route::post('/transaksi/{transaction}/reversal', [TransactionController::class, 'reverse'])
        ->middleware('can:finance.reverse')->name('finance.transactions.reverse');

    Route::post('/periode/{period}/tutup', [PeriodController::class, 'close'])
        ->where('period', '\d{4}-\d{2}')->middleware('can:finance.approve')->name('finance.periods.close');

    Route::post('/periode/{period}/buka', [PeriodController::class, 'reopen'])
        ->where('period', '\d{4}-\d{2}')->middleware('can:settings.administer')->name('finance.periods.reopen');

    Route::middleware('can:finance.edit')->group(function () {
        Route::post('/anggaran', [FundController::class, 'saveBudget'])->name('finance.funds.budgets.store');
        Route::post('/kategori', [FinanceController::class, 'storeCategory'])->name('finance.categories.store');
        Route::patch('/kategori/{category}/status', [FinanceController::class, 'toggleCategory'])->name('finance.categories.toggle');
    });
});
