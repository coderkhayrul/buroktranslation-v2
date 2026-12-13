<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A refund request and its outcome. Changed only by PaymentService. */
class Refund extends Model
{
    use HasUuids;

    protected $fillable = [
        'payment_id',
        'order_id',
        'amount_cents',
        'currency',
        'status',
        'reason',
        'requested_by_user_id',
        'requested_by_admin_id',
    ];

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
            'amount_cents' => 'integer',
            'status' => RefundStatus::class,
            'decided_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function requestedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'requested_by_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'decided_by_admin_id');
    }

    public function requesterName(): string
    {
        return $this->requestedByAdmin?->name
            ?? ($this->requestedByUser ? trim($this->requestedByUser->first_name.' '.$this->requestedByUser->last_name) : 'Customer');
    }
}
