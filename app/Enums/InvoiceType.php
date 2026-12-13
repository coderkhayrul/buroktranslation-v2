<?php

declare(strict_types=1);

namespace App\Enums;

enum InvoiceType: string
{
    case Order = 'order';       // one paid order (personal accounts)
    case Monthly = 'monthly';   // all of a business account's orders in a month

    public function label(): string
    {
        return match ($this) {
            self::Order => 'Order',
            self::Monthly => 'Monthly',
        };
    }
}
