<?php

use App\Modules\Facilities\Http\Controllers\FacilityController;
use Illuminate\Support\Facades\Route;

// Izin: facilities_map.view (semua role) dan facilities_map.manage (kelola lokasi).
Route::middleware(['web', 'auth'])->prefix('peta-fasilitas')->group(function () {
    Route::middleware('can:facilities_map.manage')->group(function () {
        Route::get('/buat', [FacilityController::class, 'create'])->name('facilities.create');
        Route::post('/', [FacilityController::class, 'store'])->name('facilities.store');
        Route::get('/{facility}/ubah', [FacilityController::class, 'edit'])->whereNumber('facility')->name('facilities.edit');
        Route::patch('/{facility}', [FacilityController::class, 'update'])->whereNumber('facility')->name('facilities.update');
        Route::post('/{facility}/status', [FacilityController::class, 'toggle'])->whereNumber('facility')->name('facilities.toggle');
    });

    Route::middleware('can:facilities_map.view')->get('/', [FacilityController::class, 'index'])->name('facilities.index');
});
