<?php

namespace App\Services\Assignment;

use App\Models\Ticket;
use App\Models\User;

interface TicketAssigner
{
    /**
     * The agent who should take the ticket, or null when no agent is available.
     */
    public function pick(Ticket $ticket): ?User;
}
