<?php

namespace App\Notifications;

/**
 * Tells an agent about work that is now theirs.
 */
final class TicketAssigned extends TicketNotification
{
    protected function message(): string
    {
        return __('A ticket was assigned to you.');
    }
}
