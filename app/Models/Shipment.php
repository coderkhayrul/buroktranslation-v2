<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Enums\ShippingMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The printed copy of an order, by post or courier. Status changes go through ShipmentService. */
class Shipment extends Model
{
    protected $fillable = ['recipient_name', 'address_line', 'city', 'postal_code', 'country', 'courier', 'tracking_number', 'tracking_url', 'note'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'method' => ShippingMethod::class,
            'status' => ShipmentStatus::class,
            'fee_cents' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function addressLabel(): string
    {
        return implode(', ', array_filter([$this->address_line, $this->city, $this->postal_code, $this->country]));
    }
}
