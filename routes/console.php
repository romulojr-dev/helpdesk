<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// API tokens expire after thirty days; clear out the dead ones.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// The demo is shared, so visitors' changes are cleared daily. It is checked often
// because the host sleeps when idle and would miss a set time of day.
Schedule::command('demo:reset --force --if-stale')
    ->everyFifteenMinutes()
    ->when(fn (): bool => (bool) config('helpdesk.demo_mode'));
