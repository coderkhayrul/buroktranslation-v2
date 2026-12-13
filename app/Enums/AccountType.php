<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Personal = 'personal';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Personal',
            self::Business => 'Business',
        };
    }
}
