<?php

namespace App\Notifications;

/**
 * Tells the assigned agent that the customer answered.
 */
final class RequesterReplied extends TicketNotification
{
    protected function message(): string
    {
        return __('The customer replied to a ticket assigned to you.');
    }
}
