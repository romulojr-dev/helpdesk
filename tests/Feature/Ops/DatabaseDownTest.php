<?php

use Illuminate\Support\Facades\DB;

// No RefreshDatabase here: the point is a database that cannot be reached.
it('answers 503, not an error page, when the database is down', function () {
    config([
        'database.connections.mysql.port' => 1,
        // Give up quickly, so the test does not sit out the default timeout.
        'database.connections.mysql.options' => [PDO::ATTR_TIMEOUT => 1],
        'queue.default' => 'database',
    ]);
    DB::purge('mysql');

    $this->get('/health')
        ->assertServiceUnavailable()
        ->assertExactJson(['status' => 'fail', 'checks' => ['database' => 'fail', 'queue' => 'fail']])
        ->assertDontSee('SQLSTATE');

    DB::purge('mysql');
});
