<?php

declare(strict_types=1);

namespace App\Enums;

/** How a printed copy is sent. Prices live in Settings -> Pricing. */
enum ShippingMethod: string
{
    case Priority = 'priority';
    case Overnight = 'overnight';
    case International = 'international';

    public function label(): string
    {
        return match ($this) {
            self::Priority => 'Priority mail',
            self::Overnight => 'Overnight courier',
            self::International => 'International express',
        };
    }

    /** As shown on the order form, before the price. */
    public function optionLabel(): string
    {
        return match ($this) {
            self::Priority => 'Priority mail, 2 to 3 days',
            self::Overnight => 'Overnight courier',
            self::International => 'International express',
        };
    }

    /** The pricing setting that holds this method's price (priority keeps the original key). */
    public function settingKey(): string
    {
        return match ($this) {
            self::Priority => 'printed_copy_shipping_fee',
            self::Overnight => 'shipping_overnight_fee',
            self::International => 'shipping_international_fee',
        };
    }
}
