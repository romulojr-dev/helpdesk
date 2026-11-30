<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case Admin = 'admin';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }
}
