<?php

namespace App\Enums;

/**
 * The ready-made views of the agent inbox.
 */
enum InboxTab: string
{
    case Unresolved = 'unresolved';
    case Mine = 'mine';
    case Unassigned = 'unassigned';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Mine => 'Assigned to me',
            default => ucfirst($this->value),
        };
    }

    /**
     * Whether the view picks tickets by who handles them.
     */
    public function choosesHandler(): bool
    {
        return $this === self::Mine || $this === self::Unassigned;
    }
}
