<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\ServiceType;

/**
 * Delivery time, the same rule the order form shows: 24 hours (12 with rush), plus one more
 * day (half a day with rush) per 5 pages over 3, or per 2,000 words over 1,500.
 */
final class Turnaround
{
    public static function hours(ServiceType $service, int $quantity, bool $rush): int
    {
        $extraDays = $service === ServiceType::Certified
            ? (int) ceil(max(0, $quantity - 3) / 5)
            : (int) ceil(max(0, $quantity - 1500) / 2000);

        return ($rush ? 12 : 24) * (1 + $extraDays);
    }
}
