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
        'business_account_id',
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

    /** @return BelongsTo<BusinessAccount, $this> */
    public function businessAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** @return HasMany<Payment, $this> online payments of a monthly (Net-30) invoice */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** A customer may open their own invoices, and their company's when they manage its team. */
    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id
            || ($user->managesTeam() && $this->business_account_id !== null && $this->business_account_id === $user->business_account_id);
    }

    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $user): void
    {
        $query->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($user): void {
            $q->where('user_id', $user->id);

            if ($user->managesTeam()) {
                $q->orWhere('business_account_id', $user->business_account_id);
            }
        });
    }

    /** @return HasMany<Order, $this> every order billed on this invoice */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
