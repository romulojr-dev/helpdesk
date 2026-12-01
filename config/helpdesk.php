<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | Enables the one-click demo logins and seeds the demo accounts. Never turn
    | this on for an installation that holds real data.
    |
    */

    'demo_mode' => (bool) env('DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Health check
    |--------------------------------------------------------------------------
    |
    | /health fails when a queued job has been ready this long without a worker
    | taking it.
    |
    */

    'health' => [
        'queue_max_wait_seconds' => 600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerts
    |--------------------------------------------------------------------------
    |
    | A Discord or Slack incoming webhook that is told when staff make a ticket
    | urgent. Leave it empty to switch alerts off.
    |
    */

    'alerts' => [
        'webhook_url' => env('HELPDESK_ALERT_WEBHOOK_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Assignment
    |--------------------------------------------------------------------------
    |
    | How new tickets pick an agent: "least_busy" or "round_robin".
    |
    */

    'assigner' => env('HELPDESK_ASSIGNER', 'least_busy'),

    /*
    |--------------------------------------------------------------------------
    | Service level targets
    |--------------------------------------------------------------------------
    |
    | Calendar hours from the moment a ticket is created, by priority.
    |
    */

    'sla' => [
        'urgent' => ['first_response' => 1, 'resolution' => 8],
        'high' => ['first_response' => 4, 'resolution' => 24],
        'medium' => ['first_response' => 8, 'resolution' => 72],
        'low' => ['first_response' => 24, 'resolution' => 120],
    ],

];
