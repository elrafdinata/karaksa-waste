<?php

use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Hanya perlu login; hasil dibatasi izin tiap modul di SearchService.
Route::middleware(['web', 'auth'])->prefix('cari')->group(function () {
    Route::get('/', [SearchController::class, 'index'])->name('search.index');
    Route::get('/saran', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
    Route::post('/riwayat/hapus', [SearchController::class, 'clearHistory'])->name('search.history.clear');
});
