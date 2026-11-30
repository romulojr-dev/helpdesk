<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Target for the first staff reply, in calendar hours.
     */
    public function firstReplyHours(): int
    {
        return config()->integer("helpdesk.sla.{$this->value}.first_response");
    }
}
