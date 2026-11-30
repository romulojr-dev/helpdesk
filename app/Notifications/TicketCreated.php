<?php

namespace App\Notifications;

/**
 * Confirms to the customer that their ticket arrived.
 */
final class TicketCreated extends TicketNotification
{
    protected function message(): string
    {
        return __('We received your ticket.');
    }
}
