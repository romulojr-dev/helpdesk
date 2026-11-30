<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Plain wording for the person who raised the ticket: whose turn it is.
     */
    public function requesterLabel(): string
    {
        return match ($this) {
            self::Open => 'Waiting for support',
            self::Pending => 'Waiting for you',
            default => $this->label(),
        };
    }

    /**
     * Statuses that still need work from staff or the requester.
     *
     * @return list<self>
     */
    public static function unresolved(): array
    {
        return [self::Open, self::Pending];
    }
}
