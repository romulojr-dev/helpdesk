<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\DownloadExportController;
use App\Livewire\Tickets;
use App\Models\Ticket;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::post('demo-login/{role}', DemoLoginController::class)
    ->middleware(['guest', 'throttle:20,1'])
    ->name('demo.login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('exports/{export}/download', DownloadExportController::class)
        ->can('download', 'export')
        ->whereNumber('export')
        ->name('exports.download');

    Route::livewire('inbox', Tickets\Inbox::class)
        ->can('viewInbox', Ticket::class)
        ->name('inbox');

    Route::livewire('tickets', Tickets\Index::class)
        ->can('create', Ticket::class)
        ->name('tickets.index');
    Route::livewire('tickets/create', Tickets\Create::class)
        ->can('create', Ticket::class)
        ->name('tickets.create');
    Route::livewire('tickets/{ticket}', Tickets\Show::class)
        ->can('view', 'ticket')
        ->whereNumber('ticket')
        ->name('tickets.show');
});

require __DIR__.'/settings.php';
