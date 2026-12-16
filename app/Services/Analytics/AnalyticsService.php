<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Enums\AnalyticsRange;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\ServiceType;
use App\Models\Language;
use App\Models\Order;
use App\Models\Quote;
use Carbon\CarbonImmutable;

/**
 * Admin → Analytics: KPIs against the previous period, the revenue / orders trend, the split by service
 * and the top language pairs. Every block is one aggregate query (grouped in SQL; time buckets are folded
 * into the display time zone in PHP, see TimeSeries). Money stays in integer cents until it is formatted.
 *
 * Revenue and orders count paid orders by paid_at (net of refunds); on-time delivery counts orders
 * delivered in the window; the quote rate is quotes sent in the window that were accepted (turned into an order).
 */
class AnalyticsService
{
    public const DATASETS = ['summary', 'trend', 'services', 'pairs'];

    /**
     * @return array{
     *     range: AnalyticsRange,
     *     kpis: array<string, array{label: string, value: string, delta: ?float, unit: string, hint: string}>,
     *     series: list<array{label: string, orders: int, revenue_cents: int, delivered: int, on_time: int}>,
     *     services: list<array{label: string, unit: string, orders: int, quantity: int, revenue_cents: int, share: float}>,
     *     pairs: list<array{label: string, orders: int, revenue_cents: int}>,
     *     quotes: array{sent: int, accepted: int}
     * }
     */
    public function report(AnalyticsRange $range): array
    {
        $now = CarbonImmutable::now($this->tz());
        $start = $range->start($now);
        $current = $this->totals($start, $now);
        $previous = $this->totals($range->shiftBack($start), $range->shiftBack($now));

        return [
            'range' => $range,
            'kpis' => $this->kpis($current, $previous),
            'series' => $this->series($range, $start, $now),
            'services' => $this->services($start, $now),
            'pairs' => $this->pairs($start, $now),
            'quotes' => ['sent' => $current['quotes_sent'], 'accepted' => $current['quotes_accepted']],
        ];
    }

    /**
     * Rows for the CSV export of one dataset.
     *
     * @return array{0: list<string>, 1: list<list<scalar|null>>}
     */
    public function export(AnalyticsRange $range, string $dataset): array
    {
        $report = $this->report($range);
        $money = fn (int $cents): string => number_format($cents / 100, 2, '.', '');

        return match ($dataset) {
            'summary' => [
                ['Metric', 'Value', 'Change vs previous period'],
                array_values(array_map(fn (array $k): array => [$k['label'], $k['value'], $k['delta'] === null ? '' : $k['delta'].$k['unit']], $report['kpis'])),
            ],
            'services' => [
                ['Service', 'Orders', 'Quantity', 'Unit', 'Revenue (USD)', 'Share of revenue (%)'],
                array_map(fn (array $s): array => [$s['label'], $s['orders'], $s['quantity'], $s['unit'], $money($s['revenue_cents']), $s['share']], $report['services']),
            ],
            'pairs' => [
                ['Language pair', 'Orders', 'Revenue (USD)'],
                array_map(fn (array $p): array => [$p['label'], $p['orders'], $money($p['revenue_cents'])], $report['pairs']),
            ],
            default => [
                ['Period', 'Orders', 'Revenue (USD)', 'Average order value (USD)', 'Delivered', 'On time'],
                array_map(fn (array $b): array => [
                    $b['label'], $b['orders'], $money($b['revenue_cents']),
                    $b['orders'] > 0 ? $money(intdiv($b['revenue_cents'], $b['orders'])) : '',
                    $b['delivered'], $b['on_time'],
                ], $report['series']),
            ],
        };
    }

    // ------------------------------------------------------------------ KPIs

    /** @return array{revenue_cents: int, orders: int, delivered: int, on_time: int, quotes_sent: int, quotes_accepted: int} */
    private function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $window = [$from->utc(), $to->utc()];

        $paid = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', $window)
            ->selectRaw('COALESCE(SUM(paid_cents), 0) as paid, COALESCE(SUM(refunded_cents), 0) as refunded, COUNT(*) as orders')
            ->first();

        $delivered = Order::query()->toBase()
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('delivered_at', $window)
            ->selectRaw('COUNT(*) as delivered, COALESCE(SUM(CASE WHEN due_at IS NULL OR delivered_at <= due_at THEN 1 ELSE 0 END), 0) as on_time')
            ->first();

        $quotes = Quote::query()->toBase()
            ->whereBetween('sent_at', $window)
            ->selectRaw("COUNT(*) as sent, COALESCE(SUM(CASE WHEN status = '".QuoteStatus::Accepted->value."' THEN 1 ELSE 0 END), 0) as accepted")
            ->first();

        return [
            'revenue_cents' => (int) $paid->paid - (int) $paid->refunded,
            'orders' => (int) $paid->orders,
            'delivered' => (int) $delivered->delivered,
            'on_time' => (int) $delivered->on_time,
            'quotes_sent' => (int) $quotes->sent,
            'quotes_accepted' => (int) $quotes->accepted,
        ];
    }

    /**
     * @param  array<string, int>  $now
     * @param  array<string, int>  $before
     * @return array<string, array{label: string, value: string, delta: ?float, unit: string, hint: string}>
     */
    private function kpis(array $now, array $before): array
    {
        $aov = fn (array $t): ?int => $t['orders'] > 0 ? intdiv($t['revenue_cents'], $t['orders']) : null;
        $rate = fn (int $part, int $whole): ?float => $whole > 0 ? round($part / $whole * 100, 1) : null;
        $points = fn (?float $a, ?float $b): ?float => $a !== null && $b !== null ? round($a - $b, 1) : null;

        $conversion = $rate($now['quotes_accepted'], $now['quotes_sent']);
        $onTime = $rate($now['on_time'], $now['delivered']);

        return [
            'revenue' => ['label' => 'Revenue', 'value' => $this->money($now['revenue_cents']), 'delta' => $this->change($now['revenue_cents'], $before['revenue_cents']), 'unit' => '%', 'hint' => 'Paid, less refunds'],
            'orders' => ['label' => 'Orders', 'value' => number_format($now['orders']), 'delta' => $this->change($now['orders'], $before['orders']), 'unit' => '%', 'hint' => 'Paid orders'],
            'aov' => ['label' => 'Average order value', 'value' => $aov($now) === null ? '—' : $this->money($aov($now), 2), 'delta' => $this->change($aov($now) ?? 0, $aov($before) ?? 0), 'unit' => '%', 'hint' => 'Revenue per paid order'],
            'conversion' => ['label' => 'Quote to order', 'value' => $conversion === null ? '—' : number_format($conversion, 1).'%', 'delta' => $points($conversion, $rate($before['quotes_accepted'], $before['quotes_sent'])), 'unit' => ' pts', 'hint' => number_format($now['quotes_accepted']).' of '.number_format($now['quotes_sent']).' quotes sent were accepted'],
            'ontime' => ['label' => 'On-time delivery', 'value' => $onTime === null ? '—' : number_format($onTime, 1).'%', 'delta' => $points($onTime, $rate($before['on_time'], $before['delivered'])), 'unit' => ' pts', 'hint' => number_format($now['on_time']).' of '.number_format($now['delivered']).' delivered by the deadline'],
        ];
    }

    // ------------------------------------------------------------------ trend

    /** @return list<array{label: string, orders: int, revenue_cents: int, delivered: int, on_time: int}> */
    private function series(AnalyticsRange $range, CarbonImmutable $start, CarbonImmutable $now): array
    {
        $tz = $this->tz();
        $weekly = $range->unit() === 'week';
        $format = SqlTime::format($weekly ? 'day' : $range->unit());

        $paid = TimeSeries::group(
            Order::query()->toBase()->whereNotNull('paid_at'), 'paid_at',
            ['SUM(paid_cents) as paid', 'SUM(refunded_cents) as refunded', 'COUNT(*) as orders'],
            $start, $now, $format, $tz,
        );
        $delivered = TimeSeries::group(
            Order::query()->toBase()->where('status', OrderStatus::Delivered->value), 'delivered_at',
            ['COUNT(*) as delivered', 'SUM(CASE WHEN due_at IS NULL OR delivered_at <= due_at THEN 1 ELSE 0 END) as on_time'],
            $start, $now, $format, $tz,
        );

        $buckets = [];

        for ($i = 0; $i < $range->buckets(); $i++) {
            $at = match ($range->unit()) {
                'hour' => $start->addHours($i),
                'week' => $start->addDays($i * 7),
                'month' => $start->addMonthsNoOverflow($i),
                default => $start->addDays($i),
            };
            $buckets[$weekly ? 'w'.$i : $at->format($format)] = [
                'label' => match ($range->unit()) {
                    'hour' => $at->format('H:00'),
                    'week' => 'Week of '.$at->format('M j'),
                    'month' => $at->format('M Y'),
                    default => $at->format('D, M j'),
                },
                'orders' => 0, 'revenue_cents' => 0, 'delivered' => 0, 'on_time' => 0,
            ];
        }

        // 90 days: daily rows folded into 7-day blocks counted from the first day of the window.
        $key = fn (string $k): string => $weekly
            ? 'w'.intdiv((int) $start->diffInDays(CarbonImmutable::createFromFormat('!Y-m-d', $k, $tz)), 7)
            : $k;

        foreach ($paid as $k => $row) {
            if (isset($buckets[$key($k)])) {
                $buckets[$key($k)]['orders'] += (int) ($row['orders'] ?? 0);
                $buckets[$key($k)]['revenue_cents'] += (int) (($row['paid'] ?? 0) - ($row['refunded'] ?? 0));
            }
        }

        foreach ($delivered as $k => $row) {
            if (isset($buckets[$key($k)])) {
                $buckets[$key($k)]['delivered'] += (int) ($row['delivered'] ?? 0);
                $buckets[$key($k)]['on_time'] += (int) ($row['on_time'] ?? 0);
            }
        }

        return array_values($buckets);
    }

    // ------------------------------------------------------------------ breakdowns

    /** @return list<array{label: string, unit: string, orders: int, quantity: int, revenue_cents: int, share: float}> */
    private function services(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->selectRaw('service_type, COUNT(*) as orders, SUM(quantity) as quantity, SUM(paid_cents) - SUM(refunded_cents) as revenue')
            ->groupBy('service_type')
            ->get()
            ->keyBy('service_type');

        $total = max(1, (int) $rows->sum('revenue'));

        return array_map(function (ServiceType $type) use ($rows, $total): array {
            $row = $rows->get($type->value);
            $revenue = (int) ($row->revenue ?? 0);

            return [
                'label' => $type->label(),
                'unit' => $type->unit().'s',
                'orders' => (int) ($row->orders ?? 0),
                'quantity' => (int) ($row->quantity ?? 0),
                'revenue_cents' => $revenue,
                'share' => round(max(0, $revenue) / $total * 100, 1),
            ];
        }, ServiceType::cases());
    }

    /** @return list<array{label: string, orders: int, revenue_cents: int}> */
    private function pairs(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): array
    {
        $rows = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->whereNotNull('source_language_id')
            ->whereNotNull('target_language_id')
            ->selectRaw('source_language_id, target_language_id, COUNT(*) as order_count, SUM(paid_cents) - SUM(refunded_cents) as revenue')
            ->groupBy('source_language_id', 'target_language_id')
            ->orderByDesc('order_count')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        // One query for every language name the pairs need.
        $names = Language::query()
            ->whereIn('id', $rows->pluck('source_language_id')->merge($rows->pluck('target_language_id'))->unique()->all())
            ->pluck('name_en', 'id');

        return $rows->map(fn (object $r): array => [
            'label' => ($names[$r->source_language_id] ?? '?').' to '.($names[$r->target_language_id] ?? '?'),
            'orders' => (int) $r->order_count,
            'revenue_cents' => (int) $r->revenue,
        ])->values()->all();
    }

    // ------------------------------------------------------------------ helpers

    private function tz(): string
    {
        return (string) config('app.display_timezone', 'UTC');
    }

    public function money(int $cents, int $decimals = 0): string
    {
        return ($cents < 0 ? '-$' : '$').number_format(abs($cents) / 100, $decimals);
    }

    /** Percent change, or null when there is nothing to compare against. */
    private function change(int|float $current, int|float $previous): ?float
    {
        return $previous > 0 ? round(($current / $previous - 1) * 100, 1) : null;
    }
}
