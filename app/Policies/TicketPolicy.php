<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Inactive users may do nothing, whichever entry point they use.
     */
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    /**
     * Listings are additionally narrowed with Ticket::visibleTo().
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * The staff inbox, which lists every ticket.
     */
    public function viewInbox(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Support figures and their CSV export.
     */
    public function viewReports(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->requester_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Customer;
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::Closed;
    }

    /**
     * Assignment, status and priority.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }
}
