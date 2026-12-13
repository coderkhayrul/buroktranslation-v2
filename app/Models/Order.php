<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderPaymentStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Minimal order (Phase 6): customer and price. Amounts are integer cents.
 * paid_cents / refunded_cents are kept by PaymentService only.
 */
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_email',
        'service_type',
        'quantity',
        'details',
        'promo_code_id',
        'promo_code',
        'subtotal_cents',
        'discount_cents',
        'total_cents',
        'currency',
    ];

    protected $attributes = [
        'currency' => 'USD',
        'payment_status' => 'unpaid',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->number ??= static::newNumber();
        });
    }

    /** "BT-" and 6 digits, like the design (BT-480211). */
    public static function newNumber(): string
    {
        do {
            $number = 'BT-'.random_int(100000, 999999);
        } while (static::query()->where('number', $number)->exists());

        return $number;
    }

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'quantity' => 'integer',
            'details' => 'array',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
            'payment_status' => OrderPaymentStatus::class,
            'paid_cents' => 'integer',
            'refunded_cents' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, [OrderPaymentStatus::Paid, OrderPaymentStatus::PartiallyRefunded, OrderPaymentStatus::Refunded], true);
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** @return HasMany<OrderFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class);
    }
}
