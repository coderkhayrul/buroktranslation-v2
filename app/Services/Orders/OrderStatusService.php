<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Linguist;
use App\Models\Order;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Support\Facades\DB;
use App\Services\Admin\AdminNotificationService;
use App\Enums\AdminNotificationType;
use App\Enums\OrderPaymentStatus;
use App\Services\Pricing\Money;

/**
 * Moves an order along its pipeline on a locked row, only from the statuses allowed,
 * and stamps the matching time (shown on the tracking timeline).
 */
class OrderStatusService
{
    private const STAMPS = [
        'files_checked' => 'files_checked_at',
        'translating' => 'translating_at',
        'in_review' => 'review_at',
        'delivered' => 'delivered_at',
        'cancelled' => 'cancelled_at',
    ];

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly OrderNotifier $notifier,
        private readonly AdminNotificationService $adminAlerts,
    ) {}

    /**
     * @param  list<OrderStatus>  $from
     * @param  array<string, mixed>  $extra  more columns to set with the change
     * @return bool whether the order moved (false when it was not in one of $from)
     */
    public function move(Order $order, OrderStatus $to, array $from, Admin|Linguist|null $by, array $extra = []): bool
    {
        $moved = DB::transaction(function () use ($order, $to, $from, $by, $extra): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, $from, true)) {
                return false;
            }

            $stamp = self::STAMPS[$to->value] ?? null;
            $locked->forceFill(['status' => $to, ...($stamp ? [$stamp => now()] : []), ...$extra])->save();
            $this->activity->order('order.status', ($by ? $this->name($by) : 'System')." moved {$locked->number} to {$to->label()}", $locked, ['status' => $to->value], $by);

            return true;
        });

        if ($moved) {
            $order->refresh();
        }

        return $moved;
    }

    /**
     * Payment arrived: the order is placed. Called by PaymentService inside its transaction;
     * the confirmation goes out after the commit.
     */
    public function markPaid(Order $order): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return;
        }

        $hours = (int) ($order->details['turnaround_hours'] ?? Turnaround::hours($order->service_type, $order->quantity, $order->rush));
        $order->forceFill(['status' => OrderStatus::Received, 'placed_at' => now(), 'due_at' => now()->addHours($hours)->startOfHour()])->save();

        DB::afterCommit(fn () => $this->notifier->placed($order));
        $this->adminAlerts->notify(
            AdminNotificationType::OrderPaid,
            $order->payment_status === OrderPaymentStatus::OnAccount
                ? 'New order :strong from '.$order->customer_name.', billed on the monthly invoice.'
                : 'New paid order :strong from '.$order->customer_name.', '.Money::display((int) $order->total_cents).'.',
            (string) $order->number,
            route('admin.orders.show', $order, false),
        );
    }

    private function name(Admin|Linguist $by): string
    {
        return $by instanceof Admin ? $by->name : $by->fullName();
    }
}
