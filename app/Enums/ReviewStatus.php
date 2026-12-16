<?php

declare(strict_types=1);

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for approval',
            self::Approved => 'Published',
            self::Hidden => 'Hidden',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 's-new',
            self::Approved => 's-done',
            self::Hidden => 's-off',
        };
    }
}
