<?php

use App\Modules\Reports\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Izin: reports.view untuk melihat (plus izin lihat modul bersangkutan), reports.export untuk mengunduh.
Route::middleware(['web', 'auth'])->prefix('laporan')->group(function () {
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/{report}', [ReportController::class, 'show'])->where('report', '[a-z_]+')->name('reports.show');
    });

    Route::get('/{report}/ekspor/{format}', [ReportController::class, 'export'])
        ->where('report', '[a-z_]+')->where('format', 'csv|xlsx|pdf')
        ->middleware('can:reports.export')->name('reports.export');
});
