<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/** The dashboard date filters. Windows are computed in the display time zone. */
enum DashboardRange: string
{
    case Today = 'today';
    case Week = '7d';
    case Month = '30d';
    case Year = '12m';

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Today',
            self::Week => 'Last 7 days',
            self::Month => 'Last 30 days',
            self::Year => 'Last 12 months',
        };
    }

    /** "Hourly", "Daily", "Monthly": how the trend chart is split. */
    public function sub(): string
    {
        return match ($this) {
            self::Today => 'Hourly',
            self::Week, self::Month => 'Daily',
            self::Year => 'Monthly',
        };
    }

    /** hour | day | month */
    public function unit(): string
    {
        return match ($this) {
            self::Today => 'hour',
            self::Week, self::Month => 'day',
            self::Year => 'month',
        };
    }

    public function buckets(): int
    {
        return match ($this) {
            self::Today => 24,
            self::Week => 7,
            self::Month => 30,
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
            self::Year => $moment->subMonthsNoOverflow(12),
        };
    }
}
