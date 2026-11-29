<?php

use App\Modules\Operations\Http\Controllers\AnnouncementCategoryController;
use App\Modules\Operations\Http\Controllers\AnnouncementController;
use App\Modules\Operations\Http\Controllers\OperationalLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    // Log operasional harian: daily_logs.view / create / edit (hak koreksi per catatan diperiksa di model).
    Route::prefix('log-harian')->group(function () {
        Route::middleware('can:daily_logs.create')->group(function () {
            Route::get('/buat', [OperationalLogController::class, 'create'])->name('oplog.create');
            Route::post('/', [OperationalLogController::class, 'store'])->name('oplog.store');
            Route::get('/{log}/ubah', [OperationalLogController::class, 'edit'])->whereNumber('log')->name('oplog.edit');
            Route::patch('/{log}', [OperationalLogController::class, 'update'])->whereNumber('log')->name('oplog.update');
            Route::post('/{log}/lampiran', [OperationalLogController::class, 'storeAttachment'])->whereNumber('log')->name('oplog.attachments.store');
            Route::delete('/{log}/lampiran/{attachment}', [OperationalLogController::class, 'destroyAttachment'])->whereNumber(['log', 'attachment'])->name('oplog.attachments.destroy');
        });

        Route::middleware('can:daily_logs.view')->group(function () {
            Route::get('/', [OperationalLogController::class, 'index'])->name('oplog.index');
            Route::get('/{log}', [OperationalLogController::class, 'show'])->whereNumber('log')->name('oplog.show');
            Route::get('/{log}/lampiran/{attachment}', [OperationalLogController::class, 'attachment'])->whereNumber(['log', 'attachment'])->name('oplog.attachments.download');
        });
    });

    // Pengumuman: announcements.view (baca), create, edit, manage (tarik dan kategori).
    Route::prefix('pengumuman')->group(function () {
        Route::middleware('can:announcements.create')->group(function () {
            Route::get('/buat', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('announcements.store');
        });

        Route::middleware('can:announcements.edit')->group(function () {
            Route::get('/{announcement}/ubah', [AnnouncementController::class, 'edit'])->whereNumber('announcement')->name('announcements.edit');
            Route::patch('/{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement')->name('announcements.update');
            Route::delete('/{announcement}/lampiran/{attachment}', [AnnouncementController::class, 'destroyAttachment'])->whereNumber(['announcement', 'attachment'])->name('announcements.attachments.destroy');
        });

        Route::middleware('can:announcements.manage')->group(function () {
            Route::get('/kategori', [AnnouncementCategoryController::class, 'index'])->name('announcements.categories');
            Route::post('/kategori', [AnnouncementCategoryController::class, 'store'])->name('announcements.categories.store');
            Route::patch('/kategori/{category}', [AnnouncementCategoryController::class, 'toggle'])->whereNumber('category')->name('announcements.categories.toggle');
            Route::post('/{announcement}/tarik', [AnnouncementController::class, 'withdraw'])->whereNumber('announcement')->name('announcements.withdraw');
            Route::post('/{announcement}/terbitkan-kembali', [AnnouncementController::class, 'republish'])->whereNumber('announcement')->name('announcements.republish');
        });

        Route::middleware('can:announcements.view')->group(function () {
            Route::get('/', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('/{announcement}', [AnnouncementController::class, 'show'])->whereNumber('announcement')->name('announcements.show');
            Route::get('/{announcement}/lampiran/{attachment}', [AnnouncementController::class, 'attachment'])->whereNumber(['announcement', 'attachment'])->name('announcements.attachments.download');
        });
    });
});
