<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
    config(['queue.default' => 'database']);
});

function waitingJob(int $availableSecondsAgo, ?int $reservedSecondsAgo = null): void
{
    DB::table('jobs')->insert([
        'queue' => 'default',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => $reservedSecondsAgo === null ? null : now()->subSeconds($reservedSecondsAgo)->getTimestamp(),
        'available_at' => now()->subSeconds($availableSecondsAgo)->getTimestamp(),
        'created_at' => now()->subSeconds($availableSecondsAgo)->getTimestamp(),
    ]);
}

it('answers 200 when the database and the queue are healthy', function () {
    $this->get('/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'queue' => 'ok']]);
});

it('stays healthy while jobs are being worked through', function () {
    waitingJob(availableSecondsAgo: 599);
    // Being worked on now.
    waitingJob(availableSecondsAgo: 3600, reservedSecondsAgo: 5);
    // Scheduled for later.
    waitingJob(availableSecondsAgo: -3600);

    $this->get('/health')->assertOk();
});

it('answers 503 when a job has waited too long for a worker', function () {
    waitingJob(availableSecondsAgo: 601);

    $this->get('/health')
        ->assertServiceUnavailable()
        ->assertExactJson(['status' => 'fail', 'checks' => ['database' => 'ok', 'queue' => 'fail']]);
});

it('answers 503 when the queue cannot be read', function () {
    config(['queue.connections.database.table' => 'missing_jobs']);

    $this->get('/health')
        ->assertServiceUnavailable()
        ->assertJsonPath('checks.database', 'ok')
        ->assertJsonPath('checks.queue', 'fail')
        ->assertDontSee('missing_jobs');
});

it('needs no sign-in and starts no session', function () {
    $response = $this->get('/health')->assertOk();

    expect($response->headers->getCookies())->toBe([]);
});

it('accepts a sync queue, which has nothing to wait', function () {
    config(['queue.default' => 'sync']);

    $this->get('/health')->assertOk();
});
