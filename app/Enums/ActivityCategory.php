<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityCategory: string
{
    case Admin = 'admin';
    case Order = 'order';
    case Payment = 'payment';
    case Security = 'security';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Order => 'Order',
            self::Payment => 'Payment',
            self::Security => 'Security',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Admin => 'fa-user-shield',
            self::Order => 'fa-cart-shopping',
            self::Payment => 'fa-credit-card',
            self::Security => 'fa-lock',
        };
    }

    /** Status pill class from admin.css. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 's-progress',
            self::Order => 's-done',
            self::Payment => 's-review',
            self::Security => 's-late',
        };
    }
}
