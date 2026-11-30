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
     * Statuses that still need work from staff or the requester.
     *
     * @return list<self>
     */
    public static function unresolved(): array
    {
        return [self::Open, self::Pending];
    }
}
