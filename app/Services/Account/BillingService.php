<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Refund;
use App\Models\User;
use App\Services\Invoices\InvoiceService;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The customer portal's billing: what is waiting to be paid (orders, quotes, Net-30 invoices),
 * payment history, invoices and refunds. Limited to what the customer may see (see Order::visibleTo).
 */
class BillingService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    /** @return Collection<int, Order> orders still waiting for their payment */
    public function pendingOrders(User $user): Collection
    {
        return Order::query()->visibleTo($user)
            ->where('status', OrderStatus::PendingPayment->value)
            ->with(['payments' => fn ($q) => $q->where('status', PaymentStatus::AwaitingTransfer->value)->latest()])
            ->latest()
            ->get();
    }

    /** @return Collection<int, Quote> quotes sent to this customer's email that can still be accepted */
    public function openQuotes(User $user): Collection
    {
        return Quote::query()
            ->where('customer_email', mb_strtolower($user->email))
            ->where('status', QuoteStatus::Sent->value)
            ->whereDate('valid_until', '>=', now()->toDateString())
            ->whereDoesntHave('order')
            ->latest('sent_at')
            ->get();
    }

    /** @return Collection<int, Invoice> open monthly invoices, with what is left to pay on each */
    public function openInvoices(User $user): Collection
    {
        return Invoice::query()->visibleTo($user)->where('status', InvoiceStatus::Open->value)->orderBy('due_at')->get()
            ->each(fn (Invoice $invoice) => $invoice->setAttribute('outstanding_cents', $this->invoices->outstandingCents($invoice)));
    }

    public function invoices(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return Invoice::query()->visibleTo($user)->with('order:id,number')->latest('issued_at')->latest('id')
            ->paginate($perPage, ['*'], 'invoices')->withQueryString();
    }

    /** Payments of the customer's orders and invoices (started checkouts that went nowhere are left out). */
    public function payments(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return Payment::query()
            ->where(fn (Builder $q) => $q
                ->whereHas('order', fn (Builder $order) => $order->visibleTo($user))
                ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->visibleTo($user)))
            ->where('status', '!=', PaymentStatus::Pending->value)
            ->with(['order:id,number', 'invoice:id,number'])
            ->latest()
            ->latest('id')
            ->paginate($perPage, ['*'], 'payments')
            ->withQueryString();
    }

    /** @return Collection<int, Refund> */
    public function refunds(User $user): Collection
    {
        return Refund::query()->whereHas('order', fn (Builder $order) => $order->visibleTo($user))
            ->with('order:id,number')->latest()->limit(20)->get();
    }

    /** @throws \Illuminate\Validation\ValidationException|\App\Services\Payments\PaymentException */
    public function payOrder(Order $order, PaymentGateway $gateway): Payment
    {
        return $this->orders->retryPayment($order, $gateway);
    }

    /** @throws \App\Services\Payments\PaymentException */
    public function payInvoice(Invoice $invoice, PaymentGateway $gateway): Payment
    {
        return $this->payments->startForInvoice($invoice, $gateway);
    }
}
