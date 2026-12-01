<?php

use Knuckles\Scribe\Config\AuthIn;
use Knuckles\Scribe\Config\Defaults;
use Knuckles\Scribe\Extracting\Strategies;

use function Knuckles\Scribe\Config\removeStrategies;

// Scribe is a development tool. The generated pages are committed to public/docs,
// so production, which installs no development packages, needs no settings.
if (! class_exists(Defaults::class)) {
    return [];
}

return [
    'title' => 'Helpdesk API',

    'description' => 'Tickets and replies over JSON, with the same permissions as the web app.',

    'intro_text' => <<<'INTRO'
        Every address starts with `/api/v1`. Each user may make 60 requests a minute.

        On the public demo you can sign in as `customer@demo.test`, `agent@demo.test` or `admin@demo.test`, each with the password `password`.
        Customers see and create their own tickets. Agents and admins see every ticket and can change it.
        INTRO,

    // The address shown in the examples. Set SCRIBE_BASE_URL to generate for another one.
    'base_url' => env('SCRIBE_BASE_URL', 'https://helpdesk-dfru.onrender.com'),

    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/*'],
                'domains' => ['*'],
            ],
            'include' => [],
            'exclude' => [],
        ],
    ],

    'type' => 'static',

    'theme' => 'default',

    'static' => [
        'output_path' => 'public/docs',
    ],

    // The pages are plain files with no server behind them to send requests from.
    'try_it_out' => [
        'enabled' => false,
    ],

    'auth' => [
        'enabled' => true,
        'default' => true,
        'in' => AuthIn::BEARER->value,
        'name' => 'Authorization',
        'use_value' => null,
        'placeholder' => '{YOUR_TOKEN}',
        'extra_info' => 'Get a token from <code>POST /api/v1/tokens</code> with your email and password. It lasts 30 days, or until you change or reset your password. Accounts with two-factor authentication cannot get one.',
    ],

    'example_languages' => ['bash', 'javascript'],

    'postman' => ['enabled' => true],

    'openapi' => ['enabled' => true, 'version' => '3.0.3'],

    'groups' => [
        'default' => 'Endpoints',
        'order' => ['Tokens', 'Tickets', 'Replies'],
    ],

    'logo' => false,

    'last_updated' => '',

    'examples' => [
        'faker_seed' => 1234,
        'models_source' => ['factoryCreate'],
    ],

    'strategies' => [
        'metadata' => [...Defaults::METADATA_STRATEGIES],
        'headers' => [
            ...Defaults::HEADERS_STRATEGIES,
            Strategies\StaticData::withSettings(data: [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
        ],
        'urlParameters' => [...Defaults::URL_PARAMETERS_STRATEGIES],
        'queryParameters' => [...Defaults::QUERY_PARAMETERS_STRATEGIES],
        'bodyParameters' => [...Defaults::BODY_PARAMETERS_STRATEGIES],
        // Example responses come from the API resources, never from calling the endpoints.
        'responses' => removeStrategies(Defaults::RESPONSES_STRATEGIES, [Strategies\Responses\ResponseCalls::class]),
        'responseFields' => [...Defaults::RESPONSE_FIELDS_STRATEGIES],
    ],

    'database_connections_to_transact' => [config('database.default')],
];
