<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An issued invoice. Lines and billing details are frozen when it is issued. */
class Invoice extends Model
{
    protected $fillable = [
        'number',
        'type',
        'status',
        'user_id',
        'order_id',
        'period_start',
        'period_end',
        'billed_to',
        'lines',
        'subtotal_cents',
        'discount_cents',
        'total_cents',
        'currency',
        'issued_at',
        'due_at',
        'paid_at',
    ];

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'billed_to' => 'array',
            'lines' => 'array',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Order, $this> the order of an order invoice */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Order, $this> every order billed on this invoice */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
