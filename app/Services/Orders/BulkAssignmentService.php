<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\AssignmentStatus;
use App\Models\Admin;
use App\Models\Linguist;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

/**
 * Offers several orders to one linguist at once (dashboard bulk action).
 * Each order goes through OrderService::assign, so every rule and log entry is the same
 * as assigning from the order page; one failing order does not stop the others.
 */
class BulkAssignmentService
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * @param  list<string>  $numbers  order numbers
     * @return array{assigned: list<string>, failed: array<string, string>}
     */
    public function assign(array $numbers, Linguist $linguist, Admin $by): array
    {
        $orders = Order::query()
            ->whereIn('number', $numbers)
            ->withExists(['assignments as has_linguist' => fn ($a) => $a->whereIn('status', AssignmentStatus::activeValues())])
            ->get()
            ->keyBy('number');

        $assigned = [];
        $failed = [];

        foreach ($numbers as $number) {
            $order = $orders->get($number);

            if ($order === null) {
                $failed[$number] = 'Order not found.';

                continue;
            }

            if ($order->has_linguist) {
                $failed[$number] = 'Already has a linguist. Reassign it from the order page.';

                continue;
            }

            if ($order->source_language_id === null || $order->target_language_id === null) {
                $failed[$number] = 'The order has no language pair.';

                continue;
            }

            // The linguist's deadline is the order's own, or a day from now when that has passed.
            $dueAt = $order->due_at !== null && $order->due_at->isFuture() ? $order->due_at : now()->addDay()->startOfHour();

            try {
                $this->orders->assign($order, $linguist, [
                    'source_language_id' => (int) $order->source_language_id,
                    'target_language_id' => (int) $order->target_language_id,
                    'units' => $order->quantity,
                    'rate' => null,
                    'due_at' => $dueAt,
                    'instructions' => null,
                ], $by, null);
                $assigned[] = $number;
            } catch (ValidationException $e) {
                $failed[$number] = (string) collect($e->errors())->flatten()->first();
            }
        }

        return ['assigned' => $assigned, 'failed' => $failed];
    }
}
