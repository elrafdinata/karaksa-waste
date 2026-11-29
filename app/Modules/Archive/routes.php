<?php

use App\Modules\Archive\Http\Controllers\ArchiveSettingsController;
use App\Modules\Archive\Http\Controllers\DocumentController;
use App\Modules\Archive\Http\Controllers\DocumentFileController;
use Illuminate\Support\Facades\Route;

// Izin: documents.view / create / edit / manage (sudah ada di katalog izin).
Route::middleware(['web', 'auth'])->prefix('arsip')->group(function () {
    Route::middleware('can:documents.create')->group(function () {
        Route::get('/buat', [DocumentController::class, 'create'])->name('archive.create');
        Route::post('/', [DocumentController::class, 'store'])->name('archive.store');
    });

    Route::middleware('can:documents.manage')->group(function () {
        Route::get('/kategori', [ArchiveSettingsController::class, 'categories'])->name('archive.categories');
        Route::post('/kategori', [ArchiveSettingsController::class, 'storeCategory'])->name('archive.categories.store');
        Route::patch('/kategori/{category}', [ArchiveSettingsController::class, 'toggleCategory'])->whereNumber('category')->name('archive.categories.toggle');
        Route::get('/log-akses', [ArchiveSettingsController::class, 'logs'])->name('archive.logs');
        Route::post('/{document}/arsipkan', [DocumentController::class, 'archive'])->whereNumber('document')->name('archive.archive');
        Route::post('/{document}/pulihkan', [DocumentController::class, 'restore'])->whereNumber('document')->name('archive.restore');
    });

    // Kepemilikan dan tingkat akses per dokumen diperiksa di controller (Document::canBeSeenBy / canBeChangedBy).
    Route::middleware('can:documents.edit')->group(function () {
        Route::patch('/{document}', [DocumentController::class, 'update'])->whereNumber('document')->name('archive.update');
        Route::post('/{document}/versi', [DocumentController::class, 'storeVersion'])->whereNumber('document')->name('archive.versions.store');
        Route::post('/{document}/tautan', [DocumentController::class, 'storeLink'])->whereNumber('document')->name('archive.links.store');
        Route::delete('/{document}/tautan/{link}', [DocumentController::class, 'destroyLink'])->whereNumber(['document', 'link'])->name('archive.links.destroy');
    });

    Route::middleware('can:documents.view')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('archive.index');
        Route::get('/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('archive.show');
        Route::get('/{document}/unduh', [DocumentFileController::class, 'current'])->whereNumber('document')->name('archive.download');
        Route::get('/{document}/versi/{version}/unduh', [DocumentFileController::class, 'version'])->whereNumber(['document', 'version'])->name('archive.versions.download');
    });
});
