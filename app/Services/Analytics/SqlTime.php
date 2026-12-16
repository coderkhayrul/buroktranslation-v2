<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Portable SQL for time-series aggregates (MySQL / MariaDB / SQLite / PostgreSQL).
 *
 * Rows are grouped by UTC hour in SQL ("2026-12-17 09"), then each hour is moved to its
 * display-time-zone bucket in PHP. That keeps GROUP BY on the database and stays correct
 * across time zones and daylight saving, with at most 24 x days rows per query.
 */
final class SqlTime
{
    /** Expression for the UTC hour of a timestamp column, as "Y-m-d H". */
    public static function hourKey(string $column): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? "to_char($column, 'YYYY-MM-DD HH24')"
            : "SUBSTR($column, 1, 13)";
    }

    /** Expression for the hours between two timestamp columns (may be fractional). */
    public static function hoursBetween(string $from, string $to): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "((julianday($to) - julianday($from)) * 24.0)",
            'pgsql' => "(EXTRACT(EPOCH FROM ($to - $from)) / 3600.0)",
            default => "(TIMESTAMPDIFF(SECOND, $from, $to) / 3600.0)",
        };
    }

    /** Move a UTC "Y-m-d H" key into the display time zone and format it as a bucket key. */
    public static function bucket(string $utcHour, string $timezone, string $format): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H', $utcHour, 'UTC')->setTimezone($timezone)->format($format);
    }

    /** Bucket key format for a unit: hour | day | month. */
    public static function format(string $unit): string
    {
        return match ($unit) {
            'hour' => 'Y-m-d H',
            'month' => 'Y-m',
            default => 'Y-m-d',
        };
    }
}
