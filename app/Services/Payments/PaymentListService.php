<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Read-only lists for Finance -> Payments and Finance -> Refunds. */
class PaymentListService
{
    /**
     * @param  array{q: ?string, status: ?string, gateway: ?string}  $filters
     * @return LengthAwarePaginator<int, Payment>
     */
    public function payments(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['order:id,number,customer_name,customer_email', 'invoice:id,number,billed_to'])
            ->when($filters['q'], fn (Builder $query, string $q) => $this->search($query, $q))
            ->when(PaymentStatus::tryFrom((string) $filters['status']), fn (Builder $query, PaymentStatus $status) => $query->where('status', $status->value))
            ->when($filters['gateway'], fn (Builder $query, string $gateway) => $query->where('gateway', $gateway))
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> count per status value, plus "all" */
    public function paymentCounts(): array
    {
        $counts = Payment::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Refund>
     */
    public function refunds(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Refund::query()
            ->with(['order:id,number,customer_name,customer_email', 'payment:id,uuid,gateway,amount_cents', 'requestedByUser:id,first_name,last_name', 'requestedByAdmin:id,name'])
            ->when($filters['q'], fn (Builder $query, string $q) => $query->whereHas('order', fn (Builder $order) => $this->searchOrder($order, $q)))
            ->when(RefundStatus::tryFrom((string) $filters['status']), fn (Builder $query, RefundStatus $status) => $query->where('status', $status->value))
            // The queue: oldest request first; everything else newest first.
            ->when($filters['status'] === RefundStatus::Requested->value, fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function refundCounts(): array
    {
        $counts = Refund::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    public function openRefundRequests(): int
    {
        return Refund::query()->where('status', RefundStatus::Requested->value)->count();
    }

    private function search(Builder $query, string $q): void
    {
        $like = '%'.addcslashes($q, '%_\\').'%';

        $query->where(fn (Builder $inner) => $inner
            ->where('uuid', $q)
            ->orWhere('gateway_reference', 'like', $like)
            ->orWhere('gateway_payment_id', $q)
            ->orWhereHas('order', fn (Builder $order) => $this->searchOrder($order, $q))
            ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->where('number', 'like', $like)));
    }

    private function searchOrder(Builder $order, string $q): void
    {
        $like = '%'.addcslashes($q, '%_\\').'%';

        $order->where(fn (Builder $inner) => $inner->where('number', 'like', $like)->orWhere('customer_email', 'like', $like)->orWhere('customer_name', 'like', $like));
    }
}
