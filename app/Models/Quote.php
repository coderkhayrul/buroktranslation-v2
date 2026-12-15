<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Enums\ServiceType;
use App\Enums\ShippingMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A custom price an admin offers a customer. Status, token and totals are set by QuoteService only.
 * Lines are [{label, amount_cents}].
 */
class Quote extends Model
{
    protected $fillable = [
        'customer_name', 'customer_email', 'customer_phone', 'service_type', 'source_language_id', 'target_language_id',
        'quantity', 'rush', 'notarization', 'apostille', 'shipping_method', 'request', 'message', 'turnaround_hours', 'valid_until',
    ];

    protected $hidden = ['token_hash'];

    protected $attributes = ['status' => 'draft', 'currency' => 'USD'];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'status' => QuoteStatus::class,
            'shipping_method' => ShippingMethod::class,
            'quantity' => 'integer',
            'rush' => 'boolean',
            'notarization' => 'boolean',
            'apostille' => 'boolean',
            'lines' => 'array',
            'total_cents' => 'integer',
            'turnaround_hours' => 'integer',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<Language, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'source_language_id');
    }

    /** @return BelongsTo<Language, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'target_language_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /** @return HasMany<QuoteFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(QuoteFile::class);
    }

    /** @return HasOne<Order, $this> */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function isExpired(): bool
    {
        return $this->status === QuoteStatus::Sent && $this->valid_until->endOfDay()->isPast();
    }

    /** The customer can still accept it. */
    public function isOpen(): bool
    {
        return $this->status === QuoteStatus::Sent && ! $this->isExpired();
    }

    public function pairLabel(): string
    {
        return ($this->source?->name_en ?? '?').' → '.($this->target?->name_en ?? '?');
    }

    public function quantityLabel(): string
    {
        $unit = $this->service_type->unit();

        return number_format($this->quantity).' '.($this->quantity === 1 ? $unit : $unit.'s');
    }
}
