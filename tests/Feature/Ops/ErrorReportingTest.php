<?php

use Sentry\Event;
use Sentry\State\HubInterface;

/**
 * The events Sentry would send. Returning null from the hook stops them here.
 *
 * @param  list<Event>  $captured
 */
function catchSentryEvents(array &$captured): void
{
    config([
        'sentry.dsn' => 'https://examplekey@o0.ingest.example.invalid/1',
        'sentry.before_send' => function (Event $event) use (&$captured): ?Event {
            $captured[] = $event;

            return null;
        },
    ]);

    app()->forgetInstance(HubInterface::class);
    app()->make(HubInterface::class);
}

it('sends an unhandled error to Sentry', function () {
    $captured = [];
    catchSentryEvents($captured);

    report(new RuntimeException('Something broke.'));

    expect($captured)->toHaveCount(1)
        ->and($captured[0]->getExceptions()[0]->getValue())->toBe('Something broke.');
});

it('sends no personal details with it', function () {
    expect(config('sentry.send_default_pii'))->toBeFalse();
});

it('is switched off in tests unless a test turns it on', function () {
    expect(config('sentry.dsn'))->toBeEmpty();
});
