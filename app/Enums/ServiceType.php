<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceType: string
{
    case Certified = 'certified';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::Certified => 'Certified translation',
            self::Standard => 'Standard translation',
        };
    }

    /** What the price is counted in. */
    public function unit(): string
    {
        return match ($this) {
            self::Certified => 'page',
            self::Standard => 'word',
        };
    }
}
