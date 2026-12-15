<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the tracking page shows. Sent only after the order number and email matched
 * (or this browser placed or paid for the order). Times are ISO 8601 (UTC).
 *
 * @property-read Order $resource
 */
class TrackedOrderResource extends JsonResource
{
    public function __construct(Order $order, private readonly ?string $linguist, private readonly bool $canAddFiles, private readonly ?string $payGateway)
    {
        parent::__construct($order);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $order = $this->resource;
        $delivered = $order->status === OrderStatus::Delivered;
        $iso = fn ($at): ?string => $at?->toIso8601String();
        $sources = $order->files->where('kind', OrderFileKind::Source)->values();
        $released = $delivered ? $order->files->filter(fn (OrderFile $f): bool => $f->kind !== OrderFileKind::Source && $f->released_at !== null)->values() : collect();

        return [
            'number' => $order->number,
            'email' => $order->customer_email,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'stage' => $order->status->stage(),
            'awaiting_payment' => $order->status === OrderStatus::PendingPayment && $order->payment_status !== OrderPaymentStatus::AwaitingTransfer,
            'awaiting_transfer' => $order->status === OrderStatus::PendingPayment && $order->payment_status === OrderPaymentStatus::AwaitingTransfer,
            'cancelled' => $order->status === OrderStatus::Cancelled,
            'service' => $order->service_type->label(),
            'from' => $order->source?->name_en,
            'to' => $order->target?->name_en,
            'quantity' => $order->quantityLabel(),
            'speed' => $order->rush ? 'Rush' : 'Standard',
            'placed' => $iso($order->placed_at ?? $order->created_at),
            'eta' => $iso($order->due_at),
            'step_times' => [$iso($order->placed_at), $iso($order->files_checked_at), $iso($order->translating_at), $iso($order->review_at), $iso($order->delivered_at)],
            'linguist' => $this->linguist,
            'files' => $sources->map(fn (OrderFile $f): array => ['name' => $f->name, 'pages' => $f->pages])->all(),
            'deliverables' => $released->map(fn (OrderFile $f): array => [
                'name' => $f->name,
                'kind' => $f->kind->label(),
                'size' => $f->sizeLabel(),
                'url' => route('track.download', [$order, $f]),
            ])->all(),
            'can_add_files' => $this->canAddFiles,
            'notify_email' => $order->notify_email,
            'notify_sms' => $order->notify_sms,
            'has_phone' => filled($order->customer_phone),
            'shipment' => $order->shipment === null ? null : [
                'method' => $order->shipment->method->label(),
                'status' => $order->shipment->status->label(),
                'courier' => $order->shipment->courier,
                'tracking_number' => $order->shipment->tracking_number,
                'tracking_url' => $order->shipment->tracking_url,
            ],
            'pay_gateway' => $this->payGateway,
            'urls' => [
                'files' => route('track.files', $order),
                'notifications' => route('track.notifications', $order),
                'pay' => route('track.pay', $order),
            ],
        ];
    }
}
