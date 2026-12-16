<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';   // waiting for the customer
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Pending => 'Waiting for customer',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open => 's-new',
            self::Pending => 's-review',
            self::Resolved => 's-done',
            self::Closed => 's-off',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::Pending], true);
    }
}
