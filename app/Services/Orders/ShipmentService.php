<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\ShipmentStatus;
use App\Models\Admin;
use App\Models\Shipment;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Printed copies: courier, tracking number and delivery status. */
class ShipmentService
{
    /** Which statuses each status can move to. */
    private const MOVES = [
        'pending' => ['ready', 'cancelled'],
        'ready' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'exception'],
        'exception' => ['shipped', 'delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Shipment>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Shipment::query()
            ->with('order')
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('tracking_number', 'like', '%'.$term.'%')
                ->orWhere('recipient_name', 'like', '%'.$term.'%')
                ->orWhereHas('order', fn (Builder $o) => $o->where('number', 'like', '%'.$term.'%'))))
            ->orderByRaw("case status when 'exception' then 0 when 'ready' then 1 when 'pending' then 2 when 'shipped' then 3 else 4 end")
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $byStatus = Shipment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['all' => (int) $byStatus->sum()] + collect(ShipmentStatus::cases())->mapWithKeys(fn (ShipmentStatus $s): array => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all();
    }

    /** @return list<ShipmentStatus> */
    public function nextStatuses(Shipment $shipment): array
    {
        return array_map(fn (string $s) => ShipmentStatus::from($s), self::MOVES[$shipment->status->value]);
    }

    /**
     * Save courier details and, optionally, move the status.
     *
     * @param  array{courier: ?string, tracking_number: ?string, tracking_url: ?string, note: ?string, status: ?string, recipient_name: string, address_line: string, city: string, postal_code: string, country: string}  $data
     *
     * @throws ValidationException
     */
    public function update(Shipment $shipment, array $data, Admin $by): Shipment
    {
        $to = filled($data['status'] ?? null) ? ShipmentStatus::from($data['status']) : $shipment->status;
        unset($data['status']);

        if ($to !== $shipment->status && ! in_array($to->value, self::MOVES[$shipment->status->value], true)) {
            throw ValidationException::withMessages(['status' => "A shipment that is {$shipment->status->label()} can't be marked {$to->label()}."]);
        }

        if ($to === ShipmentStatus::Shipped && (blank($data['courier'] ?? null) || blank($data['tracking_number'] ?? null))) {
            throw ValidationException::withMessages(['tracking_number' => 'Enter the courier and tracking number before marking it shipped.']);
        }

        $shipment->fill($data);

        if ($to !== $shipment->status) {
            $shipment->forceFill([
                'status' => $to,
                'shipped_at' => $to === ShipmentStatus::Shipped ? ($shipment->shipped_at ?? now()) : $shipment->shipped_at,
                'delivered_at' => $to === ShipmentStatus::Delivered ? now() : $shipment->delivered_at,
            ]);
        }

        $changed = $shipment->getDirty();
        $shipment->save();

        if ($changed !== []) {
            $this->activity->order('shipment.updated', "{$by->name} updated the shipment for {$shipment->order->number}".(isset($changed['status']) ? " ({$to->label()})" : ''), $shipment, ['changed' => array_keys($changed)], $by);
        }

        return $shipment;
    }
}
