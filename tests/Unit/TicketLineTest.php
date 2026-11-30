<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Support\TicketLine;

/**
 * @return array<string, string> stop label => state
 */
function stops(TicketStatus $status, bool $answered): array
{
    $ticket = new Ticket;
    $ticket->status = $status;
    // A raw value keeps this a unit test: formatting a date would need a database connection.
    $ticket->setRawAttributes($ticket->getAttributes() + ['first_responded_at' => $answered ? '2026-01-01 09:00:00' : null]);

    return collect(TicketLine::stops($ticket))->pluck('state', 'label')->all();
}

it('draws the journey of a ticket', function (TicketStatus $status, bool $answered, array $expected) {
    expect(stops($status, $answered))->toBe($expected);
})->with([
    'just sent' => [TicketStatus::Open, false, ['Sent' => 'done', 'Answered' => 'current', 'Resolved' => 'ahead']],
    'answered' => [TicketStatus::Pending, true, ['Sent' => 'done', 'Answered' => 'done', 'Resolved' => 'current']],
    'reopened' => [TicketStatus::Open, true, ['Sent' => 'done', 'Answered' => 'done', 'Resolved' => 'current']],
    'resolved' => [TicketStatus::Resolved, true, ['Sent' => 'done', 'Answered' => 'done', 'Resolved' => 'done']],
    'resolved unanswered' => [TicketStatus::Resolved, false, ['Sent' => 'done', 'Answered' => 'skipped', 'Resolved' => 'done']],
    'closed' => [TicketStatus::Closed, true, ['Sent' => 'done', 'Answered' => 'done', 'Closed' => 'done']],
    'closed unanswered' => [TicketStatus::Closed, false, ['Sent' => 'done', 'Answered' => 'skipped', 'Closed' => 'done']],
]);
