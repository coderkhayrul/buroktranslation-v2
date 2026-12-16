<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the dashboard's recent orders table (and its CSV export).
 * Expects source/target loaded and a has_linguist exists-flag.
 *
 * @mixin Order
 */
class DashboardOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        return [
            'number' => $order->number,
            'url' => route('admin.orders.show', $order),
            'service' => $order->service_type->label(),
            'customer_name' => $order->customer_name,
            'customer_email' => $order->customer_email,
            'initials' => mb_strtoupper(collect(preg_split('/\s+/', trim($order->customer_name)) ?: [])->take(2)->map(fn (string $w): string => mb_substr($w, 0, 1))->implode('')),
            'source' => $order->source?->name_en ?? '—',
            'target' => $order->target?->name_en ?? '—',
            'amount' => $order->total_cents / 100,
            'status' => $this->statusChip($order),
            'due' => $this->dueLabel($order),
            'late' => $order->isOverdue(),
            'assignable' => $order->status->isOpen(),
        ];
    }

    /** @return array{key: string, label: string, badge: string, icon: string} */
    private function statusChip(Order $order): array
    {
        if ($order->isOverdue()) {
            return ['key' => 'late', 'label' => 'Overdue', 'badge' => 's-late', 'icon' => 'fa-triangle-exclamation'];
        }

        if ($order->status->isOpen() && ! $order->has_linguist) {
            return ['key' => 'new', 'label' => 'Unassigned', 'badge' => 's-new', 'icon' => 'fa-user-slash'];
        }

        $key = match ($order->status) {
            OrderStatus::Delivered => 'delivered',
            OrderStatus::InReview => 'review',
            OrderStatus::Cancelled => 'cancelled',
            default => 'progress',
        };

        return ['key' => $key, 'label' => $order->status->label(), 'badge' => $order->status->badge(), 'icon' => $order->status->icon()];
    }

    /** "23h 40m", "3d 4h", "2h late", "Delivered" or a dash. */
    private function dueLabel(Order $order): string
    {
        if ($order->status === OrderStatus::Delivered) {
            return 'Delivered';
        }

        if (! $order->status->isOpen() || $order->due_at === null) {
            return '—';
        }

        $minutes = (int) now()->diffInMinutes($order->due_at, false);
        $abs = abs($minutes);
        $text = $abs >= 2880
            ? intdiv($abs, 1440).'d '.intdiv($abs % 1440, 60).'h'
            : intdiv($abs, 60).'h '.str_pad((string) ($abs % 60), 2, '0', STR_PAD_LEFT).'m';

        return $minutes < 0 ? $text.' late' : $text;
    }
}
