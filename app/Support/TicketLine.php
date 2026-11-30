<?php

namespace App\Support;

use App\Enums\TicketStatus;
use App\Models\Ticket;

/**
 * The three stops every ticket travels: sent, answered, resolved.
 */
final class TicketLine
{
    /**
     * State is one of done, current, skipped or ahead.
     *
     * @return list<array{label: string, state: string}>
     */
    public static function stops(Ticket $ticket): array
    {
        $finished = in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true);
        // Read raw so drawing the line never depends on a database connection.
        $answered = ($ticket->getAttributes()['first_responded_at'] ?? null) !== null;

        return [
            ['label' => 'Sent', 'state' => 'done'],
            ['label' => 'Answered', 'state' => match (true) {
                $answered => 'done',
                $finished => 'skipped',
                default => 'current',
            }],
            ['label' => $ticket->status === TicketStatus::Closed ? 'Closed' : 'Resolved', 'state' => match (true) {
                $finished => 'done',
                $answered => 'current',
                default => 'ahead',
            }],
        ];
    }
}
