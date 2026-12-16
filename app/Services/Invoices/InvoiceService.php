<?php

declare(strict_types=1);

namespace App\Services\Invoices;

use App\Enums\OrderStatus;
use App\Enums\ActivityCategory;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\OrderPaymentStatus;
use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Settings\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Invoices are issued automatically:
 * - personal accounts: one invoice per order, when it is paid;
 * - business accounts: one invoice per month listing all their orders (net terms).
 * An order is only ever billed on one invoice (orders.invoice_id).
 */
class InvoiceService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly ActivityLogService $activity,
    ) {}

    /**
     * @param  array{q: ?string, type: ?string, status: ?string, month: ?string}  $filters
     * @return LengthAwarePaginator<int, Invoice>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Invoice::query()
            ->with(['user:id,first_name,last_name,company_name', 'order:id,number'])
            ->when($filters['q'], function ($query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('number', 'like', $like)
                    ->orWhere('billed_to->email', 'like', $like)
                    ->orWhere('billed_to->name', 'like', $like)
                    ->orWhere('billed_to->company', 'like', $like));
            })
            ->when($filters['type'], fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['month'], function ($query, string $month): void {
                $start = CarbonImmutable::createFromFormat('!Y-m', $month);
                $query->whereBetween('issued_at', [$start, $start->endOfMonth()]);
            })
            ->latest('issued_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Called by PaymentService when an order has been paid. */
    public function paymentReceived(Order $order): void
    {
        if ($order->invoice_id !== null) {
            $this->settleIfPaid($order->invoice()->firstOrFail());

            return;
        }

        if ($order->business_account_id === null) {
            $this->issueForOrder($order);
        }
        // Business orders are billed on the month's invoice.
    }

    /** One invoice for one order (personal accounts). Returns the existing one when already issued. */
    public function issueForOrder(Order $order): Invoice
    {
        return DB::transaction(function () use ($order): Invoice {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->invoice_id !== null) {
                return $order->invoice()->firstOrFail();
            }

            $invoice = $this->create([
                'type' => InvoiceType::Order,
                'status' => $order->isPaid() ? InvoiceStatus::Paid : InvoiceStatus::Open,
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'billed_to' => $this->billedTo($order->user, $order),
                'lines' => $this->orderLines($order),
                'subtotal_cents' => $order->subtotal_cents,
                'discount_cents' => $order->discount_cents,
                'total_cents' => $order->total_cents,
                'currency' => $order->currency,
                'paid_at' => $order->paid_at,
            ]);

            $order->forceFill(['invoice_id' => $invoice->id])->save();

            return $invoice;
        });
    }

    /**
     * Monthly invoices for every business account with unbilled orders in that month.
     *
     * @return int how many invoices were issued
     */
    public function generateMonthly(CarbonImmutable $month, ?Admin $by = null): int
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();
        $issued = 0;

        $accountIds = $this->unbilledOrders($start, $end)->distinct()->pluck('business_account_id');

        foreach (BusinessAccount::query()->whereKey($accountIds)->get() as $account) {
            $issued += $this->issueMonthly($account, $start, $end) === null ? 0 : 1;
        }

        $this->activity->log(ActivityCategory::Payment, 'invoices.monthly_generated', "Issued {$issued} monthly invoice(s) for ".$start->format('F Y'), null, ['month' => $start->format('Y-m'), 'count' => $issued], $by);

        return $issued;
    }

    /** What is still to pay on an invoice: its Net-30 orders (orders paid up front are already settled). */
    public function outstandingCents(Invoice $invoice): int
    {
        if ($invoice->status !== InvoiceStatus::Open) {
            return 0;
        }

        return (int) $invoice->orders()->where('payment_status', OrderPaymentStatus::OnAccount->value)->sum('total_cents');
    }

    /** An invoice payment arrived: its Net-30 orders are paid and the invoice is settled. Runs in the caller's transaction. */
    public function settleOnAccount(Invoice $invoice): void
    {
        $invoice->orders()->where('payment_status', OrderPaymentStatus::OnAccount->value)->lockForUpdate()->get()
            ->each(fn (Order $order) => $order->forceFill([
                'payment_status' => OrderPaymentStatus::Paid,
                'paid_cents' => $order->paid_cents + $order->total_cents,
                'paid_at' => now(),
            ])->save());

        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();
    }

    public function pdf(Invoice $invoice, bool $download = true): Response
    {
        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'site' => $this->settings->group('general'),
        ])->setPaper('a4');

        return $download ? $pdf->download($invoice->number.'.pdf') : $pdf->stream($invoice->number.'.pdf');
    }

    private function issueMonthly(BusinessAccount $account, CarbonImmutable $start, CarbonImmutable $end): ?Invoice
    {
        return DB::transaction(function () use ($account, $start, $end): ?Invoice {
            $orders = $this->unbilledOrders($start, $end)
                ->where('business_account_id', $account->id)
                ->orderByRaw('coalesce(paid_at, placed_at)')
                ->lockForUpdate()
                ->get();

            $exists = Invoice::query()->where('business_account_id', $account->id)->where('type', InvoiceType::Monthly->value)->whereDate('period_start', $start)->exists();

            if ($orders->isEmpty() || $exists) {
                return null;
            }

            $lines = $orders->flatMap(fn (Order $order): array => array_map(
                fn (array $line): array => [...$line, 'description' => $order->number.' · '.$line['description']],
                $this->orderLines($order),
            ))->values()->all();

            // Net-30 orders are paid with the invoice; orders paid up front are listed as paid.
            $open = $orders->contains(fn (Order $order): bool => $order->payment_status === OrderPaymentStatus::OnAccount);
            $owner = $account->owner()->first();

            $invoice = $this->create([
                'type' => InvoiceType::Monthly,
                'status' => $open ? InvoiceStatus::Open : InvoiceStatus::Paid,
                'user_id' => $owner?->id,
                'business_account_id' => $account->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'billed_to' => $this->billedToAccount($account, $owner),
                'lines' => $lines,
                'subtotal_cents' => (int) $orders->sum('subtotal_cents'),
                'discount_cents' => (int) $orders->sum('discount_cents'),
                'total_cents' => (int) $orders->sum('total_cents'),
                'currency' => $orders->first()->currency,
                'due_at' => $open ? now()->addDays($account->net_terms_days)->endOfDay() : null,
                'paid_at' => $open ? null : $orders->max('paid_at'),
            ]);

            Order::query()->whereKey($orders->modelKeys())->update(['invoice_id' => $invoice->id]);

            return $invoice;
        });
    }

    /** A monthly invoice becomes paid once every order on it is paid. */
    private function settleIfPaid(Invoice $invoice): void
    {
        $unpaid = $invoice->orders()->whereIn('payment_status', [OrderPaymentStatus::Unpaid->value, OrderPaymentStatus::AwaitingTransfer->value, OrderPaymentStatus::OnAccount->value])->exists();

        if ($invoice->status === InvoiceStatus::Open && ! $unpaid) {
            $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();
        }
    }

    /** @param array<string, mixed> $attributes */
    private function create(array $attributes): Invoice
    {
        $invoice = Invoice::query()->create(['number' => 'TMP-'.Str::random(24), 'issued_at' => now(), ...$attributes]);

        // Numbered from the row id: unique and in issue order.
        $invoice->forceFill(['number' => sprintf('INV-%s-%06d', $invoice->issued_at->format('Y'), $invoice->id)])->save();

        return $invoice;
    }

    /**
     * A business account's orders of the period not yet on an invoice: those paid up front in it,
     * and Net-30 orders placed in it (they are paid with the invoice). Unpaid checkouts are never billed.
     */
    private function unbilledOrders(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->whereNull('invoice_id')
            ->whereNotNull('business_account_id')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $paid) => $paid
                    ->whereIn('payment_status', [OrderPaymentStatus::Paid->value, OrderPaymentStatus::PartiallyRefunded->value, OrderPaymentStatus::Refunded->value])
                    ->whereBetween('paid_at', [$start, $end]))
                ->orWhere(fn (Builder $net) => $net
                    ->where('payment_status', OrderPaymentStatus::OnAccount->value)
                    ->where('status', '!=', OrderStatus::Cancelled->value)
                    ->whereBetween('placed_at', [$start, $end])));
    }

    /** @return array{name: string, email: string, company: ?string, address?: ?string, tax_id?: ?string} */
    private function billedToAccount(BusinessAccount $account, ?User $owner): array
    {
        return [
            'name' => $owner?->fullName() ?? $account->name,
            'email' => $account->billing_email,
            'company' => $account->name,
            'address' => collect([$account->address_line, trim($account->postal_code.' '.$account->city), $account->country])->filter()->implode(', ') ?: null,
            'tax_id' => $account->tax_id,
        ];
    }

    /** @return array{name: string, email: string, company: ?string} */
    private function billedTo(?User $user, ?Order $order): array
    {
        return [
            'name' => $user !== null ? trim($user->first_name.' '.$user->last_name) : (string) $order?->customer_name,
            'email' => $user?->email ?? (string) $order?->customer_email,
            'company' => $user?->company_name,
        ];
    }

    /**
     * Invoice lines from the priced lines saved on the order, or one summary line.
     *
     * @return list<array{key: string, description: string, amount_cents: int}>
     */
    private function orderLines(Order $order): array
    {
        $lines = array_map(fn (array $line): array => [
            'key' => (string) ($line['key'] ?? 'line'),
            'description' => (string) ($line['label'] ?? 'Translation'),
            'amount_cents' => (int) ($line['amount_cents'] ?? 0),
        ], (array) ($order->details['lines'] ?? []));

        if ($lines === []) {
            $unit = $order->service_type->unit();
            $lines[] = [
                'key' => 'translation',
                'description' => sprintf('%s, %s %s%s', $order->service_type->label(), number_format($order->quantity), $unit, $order->quantity === 1 ? '' : 's'),
                'amount_cents' => $order->subtotal_cents,
            ];
        }

        return $lines;
    }
}
