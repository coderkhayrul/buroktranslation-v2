<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GatewayMode;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One attempt to pay an order through one gateway. Changed only by PaymentService. */
class Payment extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'order_id',
        'invoice_id',
        'gateway',
        'mode',
        'status',
        'amount_cents',
        'currency',
        'idempotency_key',
        'gateway_reference',
        'gateway_payment_id',
        'checkout_url',
        'instructions',
        'failure_reason',
    ];

    /** The integer id stays the primary key; "uuid" is the public reference. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'mode' => GatewayMode::class,
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'refunded_cents' => 'integer',
            'instructions' => 'array',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Invoice, $this> a monthly invoice paid online (then order_id is empty) */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** What was paid for: the order number, or the invoice number. */
    public function reference(): string
    {
        return $this->order?->number ?? (string) $this->invoice?->number;
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin_id');
    }

    public function isRefundable(): bool
    {
        // Invoice payments cover several orders: refund those by bank, outside the per-order refund flow.
        return $this->order_id !== null && $this->status === PaymentStatus::Succeeded && $this->amount_cents > $this->refunded_cents;
    }
}
