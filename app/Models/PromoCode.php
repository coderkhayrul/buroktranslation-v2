<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'min_subtotal',
        'max_discount',
        'starts_at',
        'expires_at',
        'max_redemptions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'max_redemptions' => 'integer',
            'redemptions_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** active, scheduled, expired, used_up or inactive (for lists and filters). */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->expires_at !== null && $this->expires_at->isPast() => 'expired',
            $this->max_redemptions !== null && $this->redemptions_count >= $this->max_redemptions => 'used_up',
            $this->starts_at !== null && $this->starts_at->isFuture() => 'scheduled',
            default => 'active',
        };
    }

    /** Codes are case-insensitive: always stored uppercase. */
    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => mb_strtoupper(trim($value)));
    }
}
