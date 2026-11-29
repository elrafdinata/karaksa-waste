<?php

use App\Modules\Help\Http\Controllers\HelpController;
use App\Modules\Help\Http\Controllers\HelpManageController;
use App\Modules\Help\Http\Controllers\TicketGuideController;
use Illuminate\Support\Facades\Route;

// Izin: help_center.view (baca, semua role) dan help_center.manage (kelola konten).
Route::middleware(['web', 'auth'])->group(function () {
    Route::prefix('bantuan')->group(function () {
        Route::middleware('can:help_center.manage')->prefix('kelola')->group(function () {
            Route::get('/', [HelpManageController::class, 'index'])->name('help.manage');
            Route::get('/artikel/buat', [HelpManageController::class, 'create'])->name('help.articles.create');
            Route::post('/artikel', [HelpManageController::class, 'store'])->name('help.articles.store');
            Route::get('/artikel/{article}/ubah', [HelpManageController::class, 'edit'])->whereNumber('article')->name('help.articles.edit');
            Route::patch('/artikel/{article}', [HelpManageController::class, 'update'])->whereNumber('article')->name('help.articles.update');
            Route::post('/artikel/{article}/status', [HelpManageController::class, 'status'])->whereNumber('article')->name('help.articles.status');
            Route::get('/kategori', [HelpManageController::class, 'categories'])->name('help.categories');
            Route::post('/kategori', [HelpManageController::class, 'storeCategory'])->name('help.categories.store');
            Route::patch('/kategori/{category}', [HelpManageController::class, 'toggleCategory'])->whereNumber('category')->name('help.categories.toggle');
        });

        Route::middleware('can:help_center.view')->group(function () {
            Route::get('/', [HelpController::class, 'index'])->name('help.index');
            Route::get('/tur', [HelpController::class, 'tour'])->name('help.tour');
            Route::post('/tur/selesai', [HelpController::class, 'completeTour'])->name('help.tour.complete');
            Route::post('/tur/lewati', [HelpController::class, 'skipTour'])->name('help.tour.skip');
            Route::get('/artikel/{article}', [HelpController::class, 'show'])->whereNumber('article')->name('help.show');
            Route::get('/artikel/{article}/langkah/{step}/gambar', [HelpController::class, 'stepImage'])->whereNumber(['article', 'step'])->name('help.steps.image');
        });
    });

    // Panduan terkait tiket: pemegang izin edit tiket yang boleh menangani tiket tersebut.
    Route::middleware('can:tickets.edit')->prefix('pengaduan')->group(function () {
        Route::post('/{ticket}/panduan', [TicketGuideController::class, 'store'])->whereNumber('ticket')->name('tickets.guides.store');
        Route::delete('/{ticket}/panduan/{article}', [TicketGuideController::class, 'destroy'])->whereNumber(['ticket', 'article'])->name('tickets.guides.destroy');
    });
});
