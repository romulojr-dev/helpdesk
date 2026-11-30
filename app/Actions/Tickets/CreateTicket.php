<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class CreateTicket
{
    /**
     * @param  array{subject: string, category_id: int, description: string}  $attributes
     */
    public function handle(User $requester, array $attributes): Ticket
    {
        Gate::forUser($requester)->authorize('create', Ticket::class);

        $ticket = new Ticket($attributes);
        $ticket->requester()->associate($requester);
        $ticket->save();

        return $ticket;
    }
}
