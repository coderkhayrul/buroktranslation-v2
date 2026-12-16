<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/** Date filters on the Analytics page. Windows are computed in the display time zone. */
enum AnalyticsRange: string
{
    case Today = 'today';
    case Week = '7d';
    case Month = '30d';
    case Quarter = '90d';
    case Year = '12m';

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Today',
            self::Week => 'Last 7 days',
            self::Month => 'Last 30 days',
            self::Quarter => 'Last 90 days',
            self::Year => 'Last 12 months',
        };
    }

    /** Short button text. */
    public function short(): string
    {
        return match ($this) {
            self::Today => 'Today',
            self::Week => '7 days',
            self::Month => '30 days',
            self::Quarter => '90 days',
            self::Year => '12 months',
        };
    }

    /** hour | day | week | month: how the trend is split. */
    public function unit(): string
    {
        return match ($this) {
            self::Today => 'hour',
            self::Week, self::Month => 'day',
            self::Quarter => 'week',
            self::Year => 'month',
        };
    }

    public function buckets(): int
    {
        return match ($this) {
            self::Today => 24,
            self::Week => 7,
            self::Month => 30,
            self::Quarter => 13,
            self::Year => 12,
        };
    }

    /** First instant of the window, in the display time zone. */
    public function start(CarbonImmutable $now): CarbonImmutable
    {
        return match ($this) {
            self::Today => $now->startOfDay(),
            self::Week => $now->startOfDay()->subDays(6),
            self::Month => $now->startOfDay()->subDays(29),
            self::Quarter => $now->startOfDay()->subDays(89),
            self::Year => $now->startOfMonth()->subMonthsNoOverflow(11),
        };
    }

    /** The same window one period earlier, for the "vs previous" deltas. */
    public function shiftBack(CarbonImmutable $moment): CarbonImmutable
    {
        return match ($this) {
            self::Today => $moment->subDay(),
            self::Week => $moment->subDays(7),
            self::Month => $moment->subDays(30),
            self::Quarter => $moment->subDays(90),
            self::Year => $moment->subMonthsNoOverflow(12),
        };
    }
}
