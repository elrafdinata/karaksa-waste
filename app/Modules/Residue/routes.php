<?php

use App\Modules\Residue\Http\Controllers\ResidueController;
use Illuminate\Support\Facades\Route;

// Izin memakai yang sudah ada: residue.view / create / edit / reverse.
Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('can:residue.view')->group(function () {
        Route::get('/residu', [ResidueController::class, 'index'])->name('residue.index');
        Route::get('/residu/{record}', [ResidueController::class, 'show'])->name('residue.show');
    });

    Route::post('/residu/{record}/konfirmasi', [ResidueController::class, 'confirm'])
        ->middleware('can:residue.edit')
        ->name('residue.confirm');

    Route::post('/residu/{record}/pembuangan', [ResidueController::class, 'dispose'])
        ->middleware('can:residue.create')
        ->name('residue.dispose');

    Route::post('/residu/{record}/pembuangan/{disposal}/reversal', [ResidueController::class, 'reverseDisposal'])
        ->middleware('can:residue.reverse')
        ->name('residue.disposals.reverse');
});
