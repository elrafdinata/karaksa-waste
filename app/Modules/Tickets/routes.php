<?php

use App\Modules\Tickets\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Izin: tickets.view / create / edit / manage. Lingkup per tiket diperiksa di model Ticket.
Route::middleware(['web', 'auth'])->prefix('pengaduan')->group(function () {
    Route::middleware('can:tickets.create')->group(function () {
        Route::get('/buat', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/', [TicketController::class, 'store'])->name('tickets.store');
    });

    Route::middleware('can:tickets.edit')->group(function () {
        Route::post('/{ticket}/pesan', [TicketController::class, 'message'])->whereNumber('ticket')->name('tickets.message');
        Route::post('/{ticket}/status', [TicketController::class, 'status'])->whereNumber('ticket')->name('tickets.status');
        Route::post('/{ticket}/ambil', [TicketController::class, 'take'])->whereNumber('ticket')->name('tickets.take');
    });

    Route::middleware('can:tickets.manage')->group(function () {
        Route::post('/{ticket}/tugaskan', [TicketController::class, 'assign'])->whereNumber('ticket')->name('tickets.assign');
        Route::post('/{ticket}/buka-kembali', [TicketController::class, 'reopen'])->whereNumber('ticket')->name('tickets.reopen');
    });

    Route::middleware('can:tickets.view')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
        Route::get('/{ticket}/lampiran/{attachment}', [TicketController::class, 'attachment'])->whereNumber(['ticket', 'attachment'])->name('tickets.attachments.download');
    });
});
