<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCreated;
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
        $assignee = $this->assigner->pick($ticket);
        $ticket->assignee()->associate($assignee);
        $ticket->save();

        $requester->notify(new TicketCreated($ticket));
        $assignee?->notify(new TicketAssigned($ticket));

        return $ticket;
    }
}
