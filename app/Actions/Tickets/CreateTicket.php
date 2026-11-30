<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\User;
use App\Services\Assignment\TicketAssigner;
use Illuminate\Support\Facades\Gate;

final class CreateTicket
{
    public function __construct(private readonly TicketAssigner $assigner) {}

    /**
     * @param  array{subject: string, category_id: int, description: string}  $attributes
     */
    public function handle(User $requester, array $attributes): Ticket
    {
        Gate::forUser($requester)->authorize('create', Ticket::class);

        $ticket = new Ticket($attributes);
        $ticket->requester()->associate($requester);
        $ticket->assignee()->associate($this->assigner->pick($ticket));
        $ticket->save();

        return $ticket;
    }
}
