<?php

declare(strict_types=1);

namespace App\Enums;

enum PayoutMethod: string
{
    case Bank = 'bank';
    case PayPal = 'paypal';
    case Payoneer = 'payoneer';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Bank transfer',
            self::PayPal => 'PayPal',
            self::Payoneer => 'Payoneer',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Bank => 'fa-solid fa-building-columns',
            self::PayPal => 'fa-brands fa-paypal',
            self::Payoneer => 'fa-solid fa-wallet',
        };
    }
}
