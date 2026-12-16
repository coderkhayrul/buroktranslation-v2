<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Enums\AssignmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\RefundStatus;
use App\Enums\ReportType;
use App\Enums\ServiceType;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\LinguistPayout;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Pricing\Money;
use Carbon\CarbonImmutable;

/**
 * The admin reports. A report is a table (columns, rows, totals) plus summary cards,
 * so the page, the CSV and the PDF all render the same data.
 *
 * Values stay raw (cents, counts, percentages, hours) and are formatted at the edge
 * with display() for screens or csvValue() for exports. Column types: text | int | money | pct | hours.
 *
 * @phpstan-type Report array{
 *     type: ReportType, from: CarbonImmutable, to: CarbonImmutable, granularity: string,
 *     cards: list<array{label: string, value: int|float|null, type: string, icon: string}>,
 *     columns: list<array{key: string, label: string, type: string}>,
 *     rows: list<array<string, int|float|string|null>>,
 *     totals: array<string, int|float|string|null>
 * }
 */
class ReportService
{
    /** Longest range a report covers, in days. */
    public const MAX_DAYS = 366;

    /** Ranges up to this many days are split by day, longer ones by month. */
    private const DAILY_UP_TO = 62;

    /**
     * @param  CarbonImmutable  $from  first day, display time zone
     * @param  CarbonImmutable  $to  last day, display time zone
     * @return Report
     */
    public function build(ReportType $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $tz = $this->tz();
        $from = $from->setTimezone($tz)->startOfDay();
        $to = $to->setTimezone($tz)->endOfDay();
        $granularity = $from->diffInDays($to) < self::DAILY_UP_TO ? 'day' : 'month';

        $report = match ($type) {
            ReportType::Financial => $this->financial($from, $to, $granularity),
            ReportType::Volume => $this->volume($from, $to, $granularity),
            ReportType::Turnaround => $this->turnaround($from, $to, $granularity),
            ReportType::Payouts => $this->payouts($from, $to),
        };

        return ['type' => $type, 'from' => $from, 'to' => $to, 'granularity' => $granularity, ...$report];
    }

    // ------------------------------------------------------------------ reports

    private function financial(CarbonImmutable $from, CarbonImmutable $to, string $granularity): array
    {
        $format = SqlTime::format($granularity);
        $paid = TimeSeries::group(
            Order::query()->toBase()->whereNotNull('paid_at'),
            'paid_at',
            ['COUNT(*) as orders', 'SUM(paid_cents) as gross', 'SUM(discount_cents) as discounts'],
            $from, $to, $format, $this->tz(),
        );
        $refunds = TimeSeries::group(
            Refund::query()->toBase()->where('status', RefundStatus::Succeeded->value),
            'processed_at',
            ['SUM(amount_cents) as refunds', 'COUNT(*) as refund_count'],
            $from, $to, $format, $this->tz(),
        );

        $rows = [];

        foreach ($this->periods($from, $to, $granularity) as $key => $label) {
            $gross = (int) ($paid[$key]['gross'] ?? 0);
            $refunded = (int) ($refunds[$key]['refunds'] ?? 0);
            $rows[] = [
                'period' => $label,
                'orders' => (int) ($paid[$key]['orders'] ?? 0),
                'gross' => $gross,
                'discounts' => (int) ($paid[$key]['discounts'] ?? 0),
                'refunds' => $refunded,
                'net' => $gross - $refunded,
            ];
        }

        $totals = $this->totals($rows, ['orders', 'gross', 'discounts', 'refunds', 'net']);

        return [
            'cards' => [
                ['label' => 'Gross revenue', 'value' => $totals['gross'], 'type' => 'money', 'icon' => 'fa-dollar-sign'],
                ['label' => 'Refunds', 'value' => $totals['refunds'], 'type' => 'money', 'icon' => 'fa-rotate-left'],
                ['label' => 'Net revenue', 'value' => $totals['net'], 'type' => 'money', 'icon' => 'fa-sack-dollar'],
                ['label' => 'Average order', 'value' => $totals['orders'] > 0 ? intdiv((int) $totals['gross'], (int) $totals['orders']) : null, 'type' => 'money', 'icon' => 'fa-receipt'],
            ],
            'columns' => [
                ['key' => 'period', 'label' => 'Period', 'type' => 'text'],
                ['key' => 'orders', 'label' => 'Paid orders', 'type' => 'int'],
                ['key' => 'gross', 'label' => 'Gross', 'type' => 'money'],
                ['key' => 'discounts', 'label' => 'Discounts', 'type' => 'money'],
                ['key' => 'refunds', 'label' => 'Refunds', 'type' => 'money'],
                ['key' => 'net', 'label' => 'Net', 'type' => 'money'],
            ],
            'rows' => $rows,
            'totals' => ['period' => 'Total', ...$totals],
        ];
    }

    private function volume(CarbonImmutable $from, CarbonImmutable $to, string $granularity): array
    {
        $format = SqlTime::format($granularity);
        $tz = $this->tz();
        $orders = fn () => Order::query()->toBase();

        $created = TimeSeries::group($orders(), 'created_at', ['COUNT(*) as created'], $from, $to, $format, $tz);
        $paid = TimeSeries::group($orders()->whereNotNull('paid_at'), 'paid_at', [
            'COUNT(*) as paid',
            "SUM(CASE WHEN service_type = '".ServiceType::Certified->value."' THEN quantity ELSE 0 END) as pages",
            "SUM(CASE WHEN service_type = '".ServiceType::Standard->value."' THEN quantity ELSE 0 END) as words",
        ], $from, $to, $format, $tz);
        $delivered = TimeSeries::group($orders()->where('status', OrderStatus::Delivered->value), 'delivered_at', ['COUNT(*) as delivered'], $from, $to, $format, $tz);
        $cancelled = TimeSeries::group($orders()->where('status', OrderStatus::Cancelled->value), 'cancelled_at', ['COUNT(*) as cancelled'], $from, $to, $format, $tz);

        $rows = [];

        foreach ($this->periods($from, $to, $granularity) as $key => $label) {
            $rows[] = [
                'period' => $label,
                'created' => (int) ($created[$key]['created'] ?? 0),
                'paid' => (int) ($paid[$key]['paid'] ?? 0),
                'delivered' => (int) ($delivered[$key]['delivered'] ?? 0),
                'cancelled' => (int) ($cancelled[$key]['cancelled'] ?? 0),
                'pages' => (int) ($paid[$key]['pages'] ?? 0),
                'words' => (int) ($paid[$key]['words'] ?? 0),
            ];
        }

        $totals = $this->totals($rows, ['created', 'paid', 'delivered', 'cancelled', 'pages', 'words']);

        return [
            'cards' => [
                ['label' => 'Orders created', 'value' => $totals['created'], 'type' => 'int', 'icon' => 'fa-cart-plus'],
                ['label' => 'Orders paid', 'value' => $totals['paid'], 'type' => 'int', 'icon' => 'fa-cart-shopping'],
                ['label' => 'Paid conversion', 'value' => $totals['created'] > 0 ? round($totals['paid'] / $totals['created'] * 100, 1) : null, 'type' => 'pct', 'icon' => 'fa-arrow-trend-up'],
                ['label' => 'Delivered', 'value' => $totals['delivered'], 'type' => 'int', 'icon' => 'fa-file-circle-check'],
            ],
            'columns' => [
                ['key' => 'period', 'label' => 'Period', 'type' => 'text'],
                ['key' => 'created', 'label' => 'Created', 'type' => 'int'],
                ['key' => 'paid', 'label' => 'Paid', 'type' => 'int'],
                ['key' => 'delivered', 'label' => 'Delivered', 'type' => 'int'],
                ['key' => 'cancelled', 'label' => 'Cancelled', 'type' => 'int'],
                ['key' => 'pages', 'label' => 'Certified pages', 'type' => 'int'],
                ['key' => 'words', 'label' => 'Standard words', 'type' => 'int'],
            ],
            'rows' => $rows,
            'totals' => ['period' => 'Total', ...$totals],
        ];
    }

    private function turnaround(CarbonImmutable $from, CarbonImmutable $to, string $granularity): array
    {
        $hours = SqlTime::hoursBetween('paid_at', 'delivered_at');
        $series = TimeSeries::group(
            Order::query()->toBase()->where('status', OrderStatus::Delivered->value),
            'delivered_at',
            [
                'COUNT(*) as delivered',
                'SUM(CASE WHEN due_at IS NULL OR delivered_at <= due_at THEN 1 ELSE 0 END) as on_time',
                "SUM(CASE WHEN paid_at IS NOT NULL THEN $hours ELSE 0 END) as hours",
                'SUM(CASE WHEN paid_at IS NOT NULL THEN 1 ELSE 0 END) as timed',
                'SUM(CASE WHEN rush THEN 1 ELSE 0 END) as rush',
            ],
            $from, $to, SqlTime::format($granularity), $this->tz(),
        );

        $rows = [];

        foreach ($this->periods($from, $to, $granularity) as $key => $label) {
            $rows[] = $this->turnaroundRow($label, $series[$key] ?? []);
        }

        $totals = $this->turnaroundRow('Total', TimeSeries::sum($series));

        return [
            'cards' => [
                ['label' => 'Delivered', 'value' => $totals['delivered'], 'type' => 'int', 'icon' => 'fa-file-circle-check'],
                ['label' => 'On-time rate', 'value' => $totals['on_time_rate'], 'type' => 'pct', 'icon' => 'fa-stopwatch'],
                ['label' => 'Average turnaround', 'value' => $totals['avg_hours'], 'type' => 'hours', 'icon' => 'fa-clock'],
                ['label' => 'Late deliveries', 'value' => $totals['late'], 'type' => 'int', 'icon' => 'fa-triangle-exclamation'],
            ],
            'columns' => [
                ['key' => 'period', 'label' => 'Period', 'type' => 'text'],
                ['key' => 'delivered', 'label' => 'Delivered', 'type' => 'int'],
                ['key' => 'rush', 'label' => 'Rush', 'type' => 'int'],
                ['key' => 'on_time', 'label' => 'On time', 'type' => 'int'],
                ['key' => 'late', 'label' => 'Late', 'type' => 'int'],
                ['key' => 'on_time_rate', 'label' => 'On-time rate', 'type' => 'pct'],
                ['key' => 'avg_hours', 'label' => 'Avg turnaround', 'type' => 'hours'],
            ],
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /** @param array<string, float> $s */
    private function turnaroundRow(string $label, array $s): array
    {
        $delivered = (int) ($s['delivered'] ?? 0);
        $onTime = (int) ($s['on_time'] ?? 0);
        $timed = (int) ($s['timed'] ?? 0);

        return [
            'period' => $label,
            'delivered' => $delivered,
            'rush' => (int) ($s['rush'] ?? 0),
            'on_time' => $onTime,
            'late' => $delivered - $onTime,
            'on_time_rate' => $delivered > 0 ? round($onTime / $delivered * 100, 1) : null,
            'avg_hours' => $timed > 0 ? round(($s['hours'] ?? 0) / $timed, 1) : null,
        ];
    }

    private function payouts(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $window = [$from->utc(), $to->utc()];

        $earned = Assignment::query()->toBase()
            ->leftJoin('linguist_payouts', 'linguist_payouts.id', '=', 'assignments.payout_id')
            ->where('assignments.status', AssignmentStatus::Completed->value)
            ->whereBetween('assignments.completed_at', $window)
            ->groupBy('assignments.linguist_id')
            ->selectRaw(
                'assignments.linguist_id, COUNT(*) as jobs, SUM(assignments.payout_cents) as earned, '
                .'SUM(CASE WHEN linguist_payouts.status = ? THEN 0 ELSE assignments.payout_cents END) as unpaid',
                [PayoutStatus::Paid->value],
            )
            ->get()
            ->keyBy('linguist_id');

        $paidOut = LinguistPayout::query()->toBase()
            ->where('status', PayoutStatus::Paid->value)
            ->whereBetween('paid_at', $window)
            ->groupBy('linguist_id')
            ->selectRaw('linguist_id, SUM(amount_cents) as paid, COUNT(*) as payouts')
            ->get()
            ->keyBy('linguist_id');

        $ids = $earned->keys()->merge($paidOut->keys())->unique()->all();
        $linguists = Linguist::query()->whereIn('id', $ids)->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name']);

        $rows = $linguists->map(fn (Linguist $l): array => [
            'linguist' => $l->fullName(),
            'jobs' => (int) ($earned[$l->id]->jobs ?? 0),
            'earned' => (int) ($earned[$l->id]->earned ?? 0),
            'payouts' => (int) ($paidOut[$l->id]->payouts ?? 0),
            'paid' => (int) ($paidOut[$l->id]->paid ?? 0),
            'unpaid' => (int) ($earned[$l->id]->unpaid ?? 0),
        ])->values()->all();

        $totals = $this->totals($rows, ['jobs', 'earned', 'payouts', 'paid', 'unpaid']);

        return [
            'cards' => [
                ['label' => 'Earned by linguists', 'value' => $totals['earned'], 'type' => 'money', 'icon' => 'fa-sack-dollar'],
                ['label' => 'Paid out', 'value' => $totals['paid'], 'type' => 'money', 'icon' => 'fa-money-bill-transfer'],
                ['label' => 'Not paid yet', 'value' => $totals['unpaid'], 'type' => 'money', 'icon' => 'fa-hourglass-half'],
                ['label' => 'Linguists', 'value' => count($rows), 'type' => 'int', 'icon' => 'fa-user-check'],
            ],
            'columns' => [
                ['key' => 'linguist', 'label' => 'Linguist', 'type' => 'text'],
                ['key' => 'jobs', 'label' => 'Jobs approved', 'type' => 'int'],
                ['key' => 'earned', 'label' => 'Earned', 'type' => 'money'],
                ['key' => 'payouts', 'label' => 'Payouts', 'type' => 'int'],
                ['key' => 'paid', 'label' => 'Paid out', 'type' => 'money'],
                ['key' => 'unpaid', 'label' => 'Not paid yet', 'type' => 'money'],
            ],
            'rows' => $rows,
            'totals' => ['linguist' => 'Total', ...$totals],
        ];
    }

    // ------------------------------------------------------------------ formatting

    /** For screens and the PDF. */
    public static function display(int|float|string|null $value, string $type): string
    {
        if ($value === null) {
            return '—';
        }

        return match ($type) {
            'money' => Money::display((int) $value),
            'int' => number_format((int) $value),
            'pct' => number_format((float) $value, 1).'%',
            'hours' => number_format((float) $value, 1).' h',
            default => (string) $value,
        };
    }

    /** For CSV: plain numbers a spreadsheet can sum. */
    public static function csvValue(int|float|string|null $value, string $type): int|float|string|null
    {
        return match (true) {
            $value === null => null,
            $type === 'money' => Money::format((int) $value),
            default => $value,
        };
    }

    // ------------------------------------------------------------------ helpers

    /** Bucket key => label for every day or month in the range. @return array<string, string> */
    private function periods(CarbonImmutable $from, CarbonImmutable $to, string $granularity): array
    {
        $periods = [];
        $cursor = $granularity === 'month' ? $from->startOfMonth() : $from;

        while ($cursor <= $to) {
            $periods[$cursor->format(SqlTime::format($granularity))] = $granularity === 'month' ? $cursor->format('M Y') : $cursor->format('D, M j, Y');
            $cursor = $granularity === 'month' ? $cursor->addMonthNoOverflow() : $cursor->addDay();
        }

        return $periods;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    private function totals(array $rows, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn (string $k): array => [$k => (int) array_sum(array_column($rows, $k))])->all();
    }

    private function tz(): string
    {
        return (string) config('app.display_timezone', 'UTC');
    }
}
