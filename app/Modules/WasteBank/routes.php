<?php

use App\Modules\WasteBank\Http\Controllers\BankController;
use App\Modules\WasteBank\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: waste_bank.view / edit / submit / approve / reject.
Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('can:waste_bank.view')->group(function () {
        Route::get('/bank-sampah/setoran', [BankController::class, 'deposits'])->name('bank.deposits.index');
        Route::get('/bank-sampah/saldo', [BankController::class, 'balances'])->name('bank.balances.index');
        Route::get('/bank-sampah/saldo/{customer}', [BankController::class, 'ledger'])->name('bank.balances.show');
        Route::get('/bank-sampah/penarikan', [WithdrawalController::class, 'index'])->name('bank.withdrawals.index');
    });

    Route::post('/bank-sampah/setoran/{deposit}/verifikasi', [BankController::class, 'verify'])
        ->middleware('can:waste_bank.edit')
        ->name('bank.deposits.verify');

    Route::post('/bank-sampah/setoran/{deposit}/reversal', [BankController::class, 'reverse'])
        ->middleware('can:waste_bank.reverse')
        ->name('bank.deposits.reverse');

    Route::middleware('can:waste_bank.submit')->group(function () {
        Route::get('/bank-sampah/penarikan/buat', [WithdrawalController::class, 'create'])->name('bank.withdrawals.create');
        Route::post('/bank-sampah/penarikan', [WithdrawalController::class, 'store'])->name('bank.withdrawals.store');
    });

    Route::get('/bank-sampah/penarikan/{withdrawal}', [WithdrawalController::class, 'show'])
        ->middleware('can:waste_bank.view')
        ->name('bank.withdrawals.show');

    Route::post('/bank-sampah/penarikan/{withdrawal}/setujui', [WithdrawalController::class, 'approve'])
        ->middleware('can:waste_bank.approve')
        ->name('bank.withdrawals.approve');

    Route::post('/bank-sampah/penarikan/{withdrawal}/bayar', [WithdrawalController::class, 'pay'])
        ->middleware('can:waste_bank.approve')
        ->name('bank.withdrawals.pay');

    Route::post('/bank-sampah/penarikan/{withdrawal}/tolak', [WithdrawalController::class, 'reject'])
        ->middleware('can:waste_bank.reject')
        ->name('bank.withdrawals.reject');

    Route::post('/bank-sampah/penarikan/{withdrawal}/batalkan', [WithdrawalController::class, 'cancel'])
        ->middleware('can:waste_bank.edit')
        ->name('bank.withdrawals.cancel');
});
