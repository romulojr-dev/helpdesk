<?php

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Services\Metrics\TicketMetricsService;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function week(): DateRange
{
    return DateRange::days('2026-11-01', '2026-11-07');
}

/**
 * A resolved ticket whose reply and resolution took the given number of minutes.
 */
function resolvedTicket(
    string $createdAt,
    ?int $replyAfter,
    int $resolvedAfter,
    TicketPriority $priority = TicketPriority::Medium,
): Ticket {
    $created = CarbonImmutable::parse($createdAt);

    return Ticket::factory()->create([
        'priority' => $priority,
        'status' => 'resolved',
        'created_at' => $created,
        'first_responded_at' => $replyAfter === null ? null : $created->addMinutes($replyAfter),
        'resolved_at' => $created->addMinutes($resolvedAfter),
    ]);
}

it('counts tickets created from the first second of the range to the last', function () {
    foreach (['2026-10-31 23:59:59', '2026-11-01 00:00:00', '2026-11-07 23:59:59', '2026-11-08 00:00:00'] as $createdAt) {
        Ticket::factory()->create(['created_at' => $createdAt]);
    }

    expect(app(TicketMetricsService::class)->for(week())->created)->toBe(2);
});

it('counts tickets resolved in the range, whenever they were created', function () {
    resolvedTicket('2026-10-31 20:00:00', 60, 240);       // resolved 1 Nov 00:00
    resolvedTicket('2026-10-31 20:00:00', 60, 239);       // resolved 31 Oct 23:59
    resolvedTicket('2026-11-07 23:00:00', 1, 59);         // resolved 7 Nov 23:59
    resolvedTicket('2026-11-07 23:00:00', 1, 60);         // resolved 8 Nov 00:00

    $metrics = app(TicketMetricsService::class)->for(week());

    expect($metrics->resolved)->toBe(2)->and($metrics->created)->toBe(2);
});

it('averages the first reply and the resolution over tickets resolved in the range', function () {
    resolvedTicket('2026-11-02 09:00:00', 30, 120);
    resolvedTicket('2026-11-03 09:00:00', 90, 360);
    resolvedTicket('2026-09-01 09:00:00', 5, 10);         // resolved outside the range
    Ticket::factory()->pending()->create(['created_at' => '2026-11-04 09:00:00']);

    $metrics = app(TicketMetricsService::class)->for(week());

    expect($metrics->averageFirstResponse)->toBe(60 * 60.0)
        ->and($metrics->averageResolution)->toBe(240 * 60.0)
        ->and($metrics->answered)->toBe(2);
});

it('leaves tickets resolved without a reply out of the reply average and counts them as missed', function () {
    resolvedTicket('2026-11-02 09:00:00', 20, 60);
    resolvedTicket('2026-11-03 09:00:00', null, 60);

    $metrics = app(TicketMetricsService::class)->for(week());

    expect($metrics->averageFirstResponse)->toBe(20 * 60.0)
        ->and($metrics->answered)->toBe(1)
        ->and($metrics->resolved)->toBe(2)
        ->and($metrics->compliant)->toBe(1)
        ->and($metrics->compliance())->toBe(50.0);
});

it('requires both targets of the priority, inclusive of the exact moment', function (TicketPriority $priority, int $reply, int $resolution) {
    // Exactly on both targets.
    resolvedTicket('2026-11-02 00:00:00', $reply * 60, $resolution * 60, $priority);

    expect(app(TicketMetricsService::class)->for(week())->compliant)->toBe(1);

    // A minute late on either one.
    resolvedTicket('2026-11-02 00:00:00', $reply * 60 + 1, $resolution * 60, $priority);
    resolvedTicket('2026-11-02 00:00:00', $reply * 60, $resolution * 60 + 1, $priority);

    $metrics = app(TicketMetricsService::class)->for(DateRange::days('2026-11-01', '2026-11-30'));

    expect($metrics->resolved)->toBe(3)->and($metrics->compliant)->toBe(1);
})->with([
    [TicketPriority::Urgent, 1, 8],
    [TicketPriority::High, 4, 24],
    [TicketPriority::Medium, 8, 72],
    [TicketPriority::Low, 24, 120],
]);

it('follows the targets in the config', function () {
    config(['helpdesk.sla.medium' => ['first_response' => 1, 'resolution' => 1]]);
    resolvedTicket('2026-11-02 09:00:00', 90, 100);

    expect(app(TicketMetricsService::class)->for(week())->compliant)->toBe(0);
});

it('does not count a reopened ticket as resolved', function () {
    Ticket::factory()->create([
        'created_at' => '2026-11-02 09:00:00',
        'first_responded_at' => '2026-11-02 10:00:00',
        'resolved_at' => null,
    ]);

    expect(app(TicketMetricsService::class)->for(week())->resolved)->toBe(0);
});

it('has no averages or compliance for an empty range', function () {
    $metrics = app(TicketMetricsService::class)->for(week());

    expect($metrics->created)->toBe(0)
        ->and($metrics->resolved)->toBe(0)
        ->and($metrics->answered)->toBe(0)
        ->and($metrics->compliant)->toBe(0)
        ->and($metrics->averageFirstResponse)->toBeNull()
        ->and($metrics->averageResolution)->toBeNull()
        ->and($metrics->compliance())->toBeNull();
});
