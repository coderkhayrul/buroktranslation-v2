<?php

declare(strict_types=1);

namespace App\Enums;

enum BusinessAccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended'; // standard prices, no Net-30 and no new invitations

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Active => 's-done',
            self::Suspended => 's-late',
        };
    }
}
