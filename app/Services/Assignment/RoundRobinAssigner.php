<?php

namespace App\Services\Assignment;

use App\Models\Ticket;
use App\Models\User;

/**
 * Takes active agents in turn, continuing from whoever holds the newest
 * assigned ticket. The turn is read from the tickets, so nothing extra is stored.
 */
final class RoundRobinAssigner implements TicketAssigner
{
    public function pick(Ticket $ticket): ?User
    {
        $last = Ticket::query()->whereNotNull('assignee_id')->latest('id')->value('assignee_id');

        return User::query()->activeAgents()->where('id', '>', $last ?? 0)->orderBy('id')->first()
            ?? User::query()->activeAgents()->orderBy('id')->first();
    }
}
