<?php

namespace App\Notifications;

/**
 * Tells the customer that staff answered.
 */
final class StaffReplied extends TicketNotification
{
    protected function message(): string
    {
        return __('Support replied to your ticket.');
    }
}
