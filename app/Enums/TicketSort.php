<?php

namespace App\Enums;

enum TicketSort: string
{
    case NeedsReply = 'needs_reply';
    case Newest = 'newest';
    case Oldest = 'oldest';
    case Priority = 'priority';
    case Updated = 'updated';

    public function label(): string
    {
        return match ($this) {
            self::NeedsReply => 'Needs reply',
            self::Newest => 'Newest',
            self::Oldest => 'Oldest',
            self::Priority => 'Priority',
            self::Updated => 'Recently updated',
        };
    }
}
