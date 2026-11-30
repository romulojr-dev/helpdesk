<?php

namespace App\Services\Assignment;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives the ticket to the active agent with the fewest unresolved tickets.
 */
final class LeastBusyAssigner implements TicketAssigner
{
    public function pick(Ticket $ticket): ?User
    {
        return User::query()
            ->activeAgents()
            ->withCount(['assignedTickets' => function (Builder $query): void {
                /** @var Builder<Ticket> $query */
                $query->unresolved();
            }])
            ->orderBy('assigned_tickets_count')
            ->orderBy('id')
            ->first();
    }
}
