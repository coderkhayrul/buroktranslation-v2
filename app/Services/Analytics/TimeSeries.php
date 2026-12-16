<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;

/** Aggregates grouped by UTC hour in SQL, folded into display-time-zone buckets in PHP. */
final class TimeSeries
{
    /**
     * @param  list<string>  $aggregates  e.g. "SUM(paid_cents) as paid" (constant SQL only, never user input)
     * @return array<string, array<string, float>> bucket key => field => value
     */
    public static function group(QueryBuilder $query, string $column, array $aggregates, CarbonImmutable $from, CarbonImmutable $to, string $format, string $timezone): array
    {
        $hour = SqlTime::hourKey($column);
        $rows = $query
            ->whereBetween($column, [$from->utc(), $to->utc()])
            ->selectRaw($hour.' as bucket_hour, '.implode(', ', $aggregates))
            ->groupByRaw($hour)
            ->get();

        $out = [];

        foreach ($rows as $row) {
            $key = SqlTime::bucket((string) $row->bucket_hour, $timezone, $format);

            foreach ((array) $row as $field => $value) {
                if ($field !== 'bucket_hour') {
                    $out[$key][$field] = ($out[$key][$field] ?? 0) + (float) $value;
                }
            }
        }

        return $out;
    }

    /** @param array<string, array<string, float>> $buckets @return array<string, float> */
    public static function sum(array $buckets): array
    {
        $sum = [];

        foreach ($buckets as $fields) {
            foreach ($fields as $field => $value) {
                $sum[$field] = ($sum[$field] ?? 0) + $value;
            }
        }

        return $sum;
    }
}
