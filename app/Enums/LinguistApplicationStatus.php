<?php

declare(strict_types=1);

namespace App\Enums;

enum LinguistApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 's-new',
            self::Approved => 's-done',
            self::Rejected => 's-off',
        };
    }
}
