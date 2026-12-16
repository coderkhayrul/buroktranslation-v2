<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Enums\AssignmentStatus;
use App\Enums\DashboardRange;
use App\Enums\LinguistStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Settings\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\LazyCollection;
use Throwable;

/**
 * Live figures for the admin dashboard. Every widget is one or two aggregate queries;
 * time series are grouped in SQL by UTC hour and bucketed in the display time zone.
 * Money stays in integer cents until it is handed to the chart (dollars, for display only).
 */
class DashboardAnalyticsService
{
    /** Orders that count as "in the pipeline" for the table filters. */
    public const ORDER_FILTERS = ['all', 'new', 'progress', 'delivered'];

    public function __construct(private readonly SettingService $settings) {}

    // ------------------------------------------------------------------ range widgets (KPIs, chart, mix, pairs)

    /** Everything the range buttons redraw: KPI cards, mini stats, trend chart, service mix, add-ons and top pairs. */
    public function range(DashboardRange $range): array
    {
        $tz = $this->tz();
        $now = CarbonImmutable::now($tz);
        $start = $range->start($now);
        $prevStart = $range->shiftBack($start);
        $prevEnd = $range->shiftBack($now);
        $format = SqlTime::format($range->unit());
        [$keys, $labels] = $this->buckets($range, $start);

        $paid = $this->paidSeries($start, $now, $format);
        $prevPaid = TimeSeries::sum($this->paidSeries($prevStart, $prevEnd, $format));
        $delivered = $this->deliveredSeries($start, $now, $format);
        $prevDelivered = TimeSeries::sum($this->deliveredSeries($prevStart, $prevEnd, $format));

        $revCents = array_map(fn (string $k): int => (int) (($paid[$k]['paid'] ?? 0) - ($paid[$k]['refunded'] ?? 0)), $keys);
        $orders = array_map(fn (string $k): int => (int) ($paid[$k]['orders'] ?? 0), $keys);
        $pages = array_map(fn (string $k): int => $this->pages($delivered[$k] ?? []), $keys);

        $current = TimeSeries::sum($delivered);
        $onTime = $this->onTimePercent($current);
        $prevOnTime = $this->onTimePercent($prevDelivered);
        $onTimeSpark = array_map(fn (string $k): float => $this->onTimePercent($delivered[$k] ?? []) ?? ($onTime ?? 0.0), $keys);

        $revenue = array_sum($revCents);
        $orderCount = array_sum($orders);
        $pageCount = $this->pages($current);

        return [
            'range' => ['key' => $range->value, 'n' => $range->buckets(), 'unit' => $range->unit(), 'note' => $range->label(), 'sub' => $range->sub()],
            'labels' => $labels,
            'rev' => array_map(fn (int $c): float => $c / 100, $revCents),
            'ord' => $orders,
            'kpi' => [
                'revenue' => ['v' => $this->dollars($revenue), 'd' => $this->change($revenue, (int) (($prevPaid['paid'] ?? 0) - ($prevPaid['refunded'] ?? 0))), 'spark' => array_map(fn (int $c): float => $c / 100, $revCents)],
                'orders' => ['v' => number_format($orderCount), 'd' => $this->change($orderCount, (int) ($prevPaid['orders'] ?? 0)), 'spark' => $orders],
                'pages' => ['v' => number_format($pageCount), 'd' => $this->change($pageCount, $this->pages($prevDelivered)), 'spark' => $pages],
                'ontime' => [
                    'v' => $onTime === null ? '—' : number_format($onTime, 1).'%',
                    'd' => $onTime !== null && $prevOnTime !== null ? round($onTime - $prevOnTime, 1) : null,
                    'spark' => $onTimeSpark,
                    'pts' => true,
                ],
            ],
            'mini' => $this->miniStats($start, $now),
            'mix' => $this->serviceMix($start, $now),
            'addons' => $this->addons($start, $now),
            'pairs' => $this->topPairs($start, $now),
        ];
    }

    /**
     * Bucket keys and chart labels for the window.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function buckets(DashboardRange $range, CarbonImmutable $start): array
    {
        $keys = [];
        $labels = [];
        $format = SqlTime::format($range->unit());

        for ($i = 0; $i < $range->buckets(); $i++) {
            $at = match ($range->unit()) {
                'hour' => $start->addHours($i),
                'month' => $start->addMonthsNoOverflow($i),
                default => $start->addDays($i),
            };
            $keys[] = $at->format($format);
            $labels[] = match ($range) {
                DashboardRange::Today => $at->format('H:00'),
                DashboardRange::Week => $at->format('D j'),
                DashboardRange::Month => $at->format('M j'),
                DashboardRange::Year => $at->format('M'),
            };
        }

        return [$keys, $labels];
    }

    /** @return array<string, array<string, float>> paid / refunded cents and order count per bucket, by paid_at */
    private function paidSeries(CarbonImmutable $from, CarbonImmutable $to, string $format): array
    {
        return TimeSeries::group(
            Order::query()->toBase()->whereNotNull('paid_at'),
            'paid_at',
            ['SUM(paid_cents) as paid', 'SUM(refunded_cents) as refunded', 'COUNT(*) as orders'],
            $from, $to, $format, $this->tz(),
        );
    }

    /** @return array<string, array<string, float>> delivered orders per bucket, by delivered_at */
    private function deliveredSeries(CarbonImmutable $from, CarbonImmutable $to, string $format): array
    {
        return TimeSeries::group(
            Order::query()->toBase()->where('status', OrderStatus::Delivered->value),
            'delivered_at',
            [
                "SUM(CASE WHEN service_type = '".ServiceType::Certified->value."' THEN quantity ELSE 0 END) as page_units",
                "SUM(CASE WHEN service_type = '".ServiceType::Standard->value."' THEN quantity ELSE 0 END) as word_units",
                'COUNT(*) as delivered',
                'SUM(CASE WHEN due_at IS NULL OR delivered_at <= due_at THEN 1 ELSE 0 END) as on_time',
            ],
            $from, $to, $format, $this->tz(),
        );
    }

    /** Certified pages plus standard words counted as pages. @param array<string, float> $row */
    private function pages(array $row): int
    {
        $wordsPerPage = max(1, (int) config('documents.words_per_page', 250));

        return (int) ($row['page_units'] ?? 0) + (int) ceil(($row['word_units'] ?? 0) / $wordsPerPage);
    }

    /** @param array<string, float> $row */
    private function onTimePercent(array $row): ?float
    {
        $delivered = (float) ($row['delivered'] ?? 0);

        return $delivered > 0 ? round(($row['on_time'] ?? 0) / $delivered * 100, 1) : null;
    }

    /** @return array<string, string> */
    private function miniStats(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $window = [$from->utc(), $to->utc()];

        $turnaround = Order::query()->toBase()
            ->where('status', OrderStatus::Delivered->value)
            ->whereNotNull('paid_at')
            ->whereBetween('delivered_at', $window)
            ->selectRaw('AVG('.SqlTime::hoursBetween('paid_at', 'delivered_at').') as hours')
            ->value('hours');

        $rating = Review::query()->where('status', ReviewStatus::Approved->value)->whereBetween('created_at', $window)->avg('rating');

        return [
            'turnaround' => $turnaround === null ? '—' : number_format((float) $turnaround, 1).' h',
            'linguists' => number_format(Linguist::query()->where('status', LinguistStatus::Approved->value)->count()),
            'rating' => $rating === null ? '—' : number_format((float) $rating, 1),
            'tickets' => number_format(SupportTicket::query()->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value])->count()),
            'customers' => number_format(User::query()->whereBetween('created_at', $window)->count()),
        ];
    }

    /** Net revenue split: business accounts, then the two services for everyone else. @return list<array{name: string, color: string, v: float}> */
    private function serviceMix(CarbonImmutable $from, CarbonImmutable $to): array
    {
        // Business accounts switched off (config/features.php): every order counts under its service.
        $business = BusinessAccount::enabled() ? 'CASE WHEN business_account_id IS NULL THEN 0 ELSE 1 END' : '0';
        $rows = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->selectRaw("service_type, $business as is_business, SUM(paid_cents) as paid, SUM(refunded_cents) as refunded")
            ->groupBy('service_type')
            ->when(BusinessAccount::enabled(), fn ($q) => $q->groupByRaw($business))
            ->get();

        $totals = ['certified' => 0, 'standard' => 0, 'business' => 0];

        foreach ($rows as $row) {
            $key = (int) $row->is_business === 1 ? 'business' : (string) $row->service_type;
            $totals[$key] = ($totals[$key] ?? 0) + (int) $row->paid - (int) $row->refunded;
        }

        $mix = [
            ['name' => ServiceType::Certified->label(), 'color' => 'var(--series-1)', 'v' => $totals['certified'] / 100],
            ['name' => ServiceType::Standard->label(), 'color' => 'var(--series-2)', 'v' => $totals['standard'] / 100],
        ];

        if (BusinessAccount::enabled()) {
            $mix[] = ['name' => 'Business accounts', 'color' => 'var(--series-3)', 'v' => $totals['business'] / 100];
        }

        return $mix;
    }

    /** @return list<array{0: string, 1: int}> */
    private function addons(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->selectRaw('SUM(CASE WHEN rush THEN 1 ELSE 0 END) as rush, SUM(CASE WHEN notarization THEN 1 ELSE 0 END) as notarization, SUM(CASE WHEN printed_copy THEN 1 ELSE 0 END) as printed, SUM(CASE WHEN apostille THEN 1 ELSE 0 END) as apostille')
            ->first();

        return [
            ['Rush delivery', (int) ($row->rush ?? 0)],
            ['Notarization', (int) ($row->notarization ?? 0)],
            ['Printed copies', (int) ($row->printed ?? 0)],
            ['Apostille', (int) ($row->apostille ?? 0)],
        ];
    }

    /** @return list<array{0: string, 1: int}> */
    private function topPairs(CarbonImmutable $from, CarbonImmutable $to, int $limit = 6): array
    {
        $rows = Order::query()->toBase()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->whereNotNull('source_language_id')
            ->whereNotNull('target_language_id')
            ->selectRaw('source_language_id, target_language_id, COUNT(*) as order_count')
            ->groupBy('source_language_id', 'target_language_id')
            ->orderByDesc('order_count')
            ->limit($limit)
            ->get();

        $names = Language::query()
            ->whereIn('id', $rows->pluck('source_language_id')->merge($rows->pluck('target_language_id'))->unique()->all())
            ->pluck('name_en', 'id');

        return $rows->map(fn (object $r): array => [
            ($names[$r->source_language_id] ?? '?').' to '.($names[$r->target_language_id] ?? '?'),
            (int) $r->order_count,
        ])->values()->all();
    }

    // ------------------------------------------------------------------ live widgets (not tied to the range)

    /** Orders at each stage right now. @return list<array{label: string, icon: string, count: int, url: string}> */
    public function pipeline(): array
    {
        $byStatus = Order::query()->toBase()
            ->whereIn('status', [OrderStatus::FilesChecked->value, OrderStatus::Translating->value, OrderStatus::InReview->value])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayStart = CarbonImmutable::now($this->tz())->startOfDay()->utc();

        return [
            ['label' => 'Unassigned', 'icon' => 'fa-user-slash', 'count' => Order::query()->unassigned()->count(), 'url' => route('admin.orders.index')],
            ['label' => 'Files checked', 'icon' => 'fa-list-check', 'count' => (int) ($byStatus[OrderStatus::FilesChecked->value] ?? 0), 'url' => route('admin.orders.index', ['status' => OrderStatus::FilesChecked->value])],
            ['label' => 'Translating', 'icon' => 'fa-language', 'count' => (int) ($byStatus[OrderStatus::Translating->value] ?? 0), 'url' => route('admin.orders.index', ['status' => OrderStatus::Translating->value])],
            ['label' => 'In review', 'icon' => 'fa-user-check', 'count' => (int) ($byStatus[OrderStatus::InReview->value] ?? 0), 'url' => route('admin.orders.index', ['status' => OrderStatus::InReview->value])],
            ['label' => 'Delivered today', 'icon' => 'fa-file-circle-check', 'count' => Order::query()->where('status', OrderStatus::Delivered->value)->where('delivered_at', '>=', $todayStart)->count(), 'url' => route('admin.orders.index', ['status' => OrderStatus::Delivered->value])],
            ['label' => 'Shipping', 'icon' => 'fa-truck-fast', 'count' => Shipment::query()->whereIn('status', [ShipmentStatus::Pending->value, ShipmentStatus::Ready->value, ShipmentStatus::Shipped->value])->count(), 'url' => route('admin.shipping.index')],
        ];
    }

    /**
     * Open orders due within $hours (overdue ones first).
     *
     * @return array{count: int, urgent: int, items: Collection<int, Order>}
     */
    public function deadlinesAtRisk(int $hours = 6, int $limit = 5): array
    {
        $base = fn (): Builder => Order::query()->whereIn('status', OrderStatus::openValues())->whereNotNull('due_at');
        $horizon = now()->addHours($hours);

        return [
            'count' => $base()->where('due_at', '<=', $horizon)->count(),
            'urgent' => $base()->where('due_at', '<=', now()->addHours(3))->count(),
            'items' => $base()->where('due_at', '<=', $horizon)
                ->with(['source:id,name_en', 'target:id,name_en'])
                ->withExists(['assignments as has_linguist' => fn (Builder $a) => $a->whereIn('status', AssignmentStatus::activeValues())])
                ->orderBy('due_at')
                ->limit($limit)
                ->get(),
        ];
    }

    /**
     * Pages due this week against weekly capacity, busiest first.
     *
     * @return list<array{linguist: Linguist, languages: string, used: int, capacity: int}>
     */
    public function linguistWorkload(int $limit = 5): array
    {
        $tz = $this->tz();
        $wordsPerPage = max(1, (int) config('documents.words_per_page', 250));

        $used = [];
        Assignment::query()->toBase()
            ->whereNotIn('status', [AssignmentStatus::Declined->value, AssignmentStatus::Cancelled->value])
            ->whereBetween('due_at', [CarbonImmutable::now($tz)->startOfWeek()->utc(), CarbonImmutable::now($tz)->endOfWeek()->utc()])
            ->selectRaw('linguist_id, unit, SUM(units) as units')
            ->groupBy('linguist_id', 'unit')
            ->get()
            ->each(function (object $row) use (&$used, $wordsPerPage): void {
                $pages = $row->unit === 'word' ? (int) ceil((int) $row->units / $wordsPerPage) : (int) $row->units;
                $used[$row->linguist_id] = ($used[$row->linguist_id] ?? 0) + $pages;
            });

        $linguists = Linguist::query()
            ->where('status', LinguistStatus::Approved->value)
            ->with(['languagePairs.source:id,name_en', 'languagePairs.target:id,name_en'])
            ->orderByDesc('is_available')
            ->orderBy('first_name')
            ->get();

        return $linguists
            ->sortByDesc(fn (Linguist $l): int => $used[$l->id] ?? 0)
            ->take($limit)
            ->map(fn (Linguist $l): array => [
                'linguist' => $l,
                'languages' => $l->languagePairs
                    ->flatMap(fn ($pair): array => [$pair->source?->name_en, $pair->target?->name_en])
                    ->filter()->unique()->reject(fn (string $n): bool => $n === 'English')->take(3)->implode(', ') ?: 'English',
                'used' => (int) ($used[$l->id] ?? 0),
                'capacity' => (int) $l->weekly_capacity_pages,
            ])
            ->values()
            ->all();
    }

    /** Approved linguists for the bulk-assign picker. @return Collection<int, Linguist> */
    public function assignableLinguists(): Collection
    {
        return Linguist::query()
            ->where('status', LinguistStatus::Approved->value)
            ->orderByDesc('is_available')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'is_available']);
    }

    /** @return Collection<int, ActivityLog> */
    public function recentActivity(int $limit = 5): Collection
    {
        return ActivityLog::query()->with('causer')->latest('created_at')->latest('id')->limit($limit)->get();
    }

    /** @return array{rating: ?float, items: Collection<int, Review>} */
    public function latestReviews(int $limit = 3): array
    {
        $rating = Review::query()->where('status', ReviewStatus::Approved->value)->avg('rating');

        return [
            'rating' => $rating === null ? null : round((float) $rating, 1),
            'items' => Review::query()->latest()->latest('id')->limit($limit)->get(['id', 'rating', 'title', 'body', 'author_name', 'reply', 'status', 'created_at']),
        ];
    }

    /**
     * Health checks for the services the site depends on. State: ok | warn | off.
     *
     * @return array{problems: int, checks: list<array{label: string, icon: string, state: string, text: string}>}
     */
    public function systemStatus(): array
    {
        $checks = [$this->queueCheck(), $this->storageCheck(), $this->mailCheck(), $this->smsCheck(), $this->paymentsCheck()];

        return ['problems' => count(array_filter($checks, fn (array $c): bool => $c['state'] === 'warn')), 'checks' => $checks];
    }

    private function queueCheck(): array
    {
        $check = ['label' => 'Job queue', 'icon' => 'fa-layer-group'];

        try {
            $waiting = (int) Queue::connection()->size();
            $failedTable = (string) config('queue.failed.table', 'failed_jobs');
            $failed = DB::getSchemaBuilder()->hasTable($failedTable) ? DB::table($failedTable)->count() : 0;
        } catch (Throwable) {
            return [...$check, 'state' => 'warn', 'text' => 'Not reachable'];
        }

        if ($failed > 0) {
            return [...$check, 'state' => 'warn', 'text' => number_format($failed).' failed '.($failed === 1 ? 'job' : 'jobs')];
        }

        return [...$check, 'state' => $waiting > 100 ? 'warn' : 'ok', 'text' => $waiting > 0 ? number_format($waiting).' '.($waiting === 1 ? 'job' : 'jobs').' waiting' : 'Idle'];
    }

    private function storageCheck(): array
    {
        $check = ['label' => 'Storage', 'icon' => 'fa-hard-drive'];
        $path = storage_path('app');
        $free = @disk_free_space($path);

        if (! is_writable($path)) {
            return [...$check, 'state' => 'warn', 'text' => 'Not writable'];
        }

        if ($free === false) {
            return [...$check, 'state' => 'ok', 'text' => 'Writable'];
        }

        $gb = $free / 1024 ** 3;

        return [...$check, 'state' => $gb < 1 ? 'warn' : 'ok', 'text' => number_format($gb, 1).' GB free'];
    }

    private function mailCheck(): array
    {
        $check = ['label' => 'Email delivery', 'icon' => 'fa-envelope'];
        $mail = $this->settings->group('mail');
        $mailer = (string) ($mail['mailer'] ?? 'log');

        if (in_array($mailer, ['log', 'array'], true)) {
            return [...$check, 'state' => 'warn', 'text' => 'Logging only'];
        }

        if ($mailer === 'smtp' && blank($mail['host'] ?? null)) {
            return [...$check, 'state' => 'warn', 'text' => 'SMTP host missing'];
        }

        return [...$check, 'state' => 'ok', 'text' => strtoupper($mailer) === 'SMTP' ? 'SMTP' : ucfirst($mailer)];
    }

    private function smsCheck(): array
    {
        $check = ['label' => 'SMS', 'icon' => 'fa-comment-sms'];
        $sms = $this->settings->group('sms');

        if (! (bool) ($sms['enabled'] ?? false)) {
            return [...$check, 'state' => 'off', 'text' => 'Turned off'];
        }

        if (blank($sms['api_key'] ?? null) && ($sms['driver'] ?? '') !== 'custom') {
            return [...$check, 'state' => 'warn', 'text' => 'Credentials missing'];
        }

        return [...$check, 'state' => 'ok', 'text' => ucfirst((string) ($sms['driver'] ?? 'SMS')).' ready'];
    }

    private function paymentsCheck(): array
    {
        $check = ['label' => 'Payment gateways', 'icon' => 'fa-credit-card'];
        $p = $this->settings->group('payments');
        $enabled = [];
        $missing = [];

        foreach (['stripe' => ['Stripe', 'secret_key'], 'paypal' => ['PayPal', 'client_secret']] as $gateway => [$name, $secret]) {
            if ((bool) ($p[$gateway.'_enabled'] ?? false)) {
                $mode = (string) ($p[$gateway.'_mode'] ?? 'sandbox');
                blank($p["{$gateway}_{$mode}_{$secret}"] ?? null) ? $missing[] = $name : $enabled[] = $name;
            }
        }

        if ((bool) ($p['bank_enabled'] ?? false)) {
            $enabled[] = 'Bank transfer';
        }

        if ($missing !== []) {
            return [...$check, 'state' => 'warn', 'text' => implode(', ', $missing).' keys missing'];
        }

        return $enabled === []
            ? [...$check, 'state' => 'warn', 'text' => 'None enabled']
            : [...$check, 'state' => 'ok', 'text' => implode(', ', $enabled)];
    }

    // ------------------------------------------------------------------ recent orders table

    /** @return LengthAwarePaginator<int, Order> */
    public function orders(string $filter, ?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return $this->orderQuery($filter, $search)
            ->with(['source:id,name_en', 'target:id,name_en'])
            ->withExists(['assignments as has_linguist' => fn (Builder $a) => $a->whereIn('status', AssignmentStatus::activeValues())])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> count per filter tab, with the same search applied */
    public function orderCounts(?string $search): array
    {
        return collect(self::ORDER_FILTERS)->mapWithKeys(fn (string $f): array => [$f => $this->orderQuery($f, $search)->count()])->all();
    }

    /** Paid orders in the range, for the CSV export. @return LazyCollection<int, Order> */
    public function exportOrders(DashboardRange $range): LazyCollection
    {
        $now = CarbonImmutable::now($this->tz());

        return Order::query()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$range->start($now)->utc(), $now->utc()])
            ->with(['source:id,name_en', 'target:id,name_en'])
            ->withExists(['assignments as has_linguist' => fn (Builder $a) => $a->whereIn('status', AssignmentStatus::activeValues())])
            ->orderByDesc('id')
            ->lazyById(500, 'id');
    }

    /** @return Builder<Order> */
    private function orderQuery(string $filter, ?string $search): Builder
    {
        $active = fn (Builder $a) => $a->whereIn('status', AssignmentStatus::activeValues());

        return Order::query()
            ->where('status', '!=', OrderStatus::PendingPayment->value)
            ->when($filter === 'new', fn (Builder $q) => $q->unassigned())
            ->when($filter === 'progress', fn (Builder $q) => $q->whereIn('status', OrderStatus::openValues())->whereHas('assignments', $active))
            ->when($filter === 'delivered', fn (Builder $q) => $q->where('status', OrderStatus::Delivered->value))
            ->when(filled($search), function (Builder $q) use ($search): void {
                $like = '%'.addcslashes((string) $search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('number', 'like', $like)->orWhere('customer_name', 'like', $like)->orWhere('customer_email', 'like', $like));
            });
    }

    // ------------------------------------------------------------------ helpers

    private function tz(): string
    {
        return (string) config('app.display_timezone', 'UTC');
    }

    private function dollars(int $cents): string
    {
        return ($cents < 0 ? '-$' : '$').number_format(abs($cents) / 100);
    }

    /** Percent change, or null when there is nothing to compare against. */
    private function change(int|float $current, int|float $previous): ?float
    {
        return $previous > 0 ? round(($current / $previous - 1) * 100, 1) : null;
    }
}
