<?php

use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('tokens', [TokenController::class, 'store'])
        ->middleware('throttle:api-tokens')
        ->name('tokens.store');

    Route::middleware(['auth:sanctum', EnsureUserIsActive::class, 'verified', 'throttle:api'])->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])
            ->can('view', 'ticket')
            ->whereNumber('ticket')
            ->name('tickets.show');
        Route::patch('tickets/{ticket}', [TicketController::class, 'update'])
            ->can('update', 'ticket')
            ->whereNumber('ticket')
            ->name('tickets.update');
        Route::post('tickets/{ticket}/comments', [CommentController::class, 'store'])
            ->can('reply', 'ticket')
            ->whereNumber('ticket')
            ->name('tickets.comments.store');
    });
});
