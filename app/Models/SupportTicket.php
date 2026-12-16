<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

/** A support conversation with a customer. The number (TKT-…) is the route key. */
class SupportTicket extends Model
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'subject',
        'priority',
    ];

    protected $attributes = [
        'status' => 'open',
        'priority' => 'normal',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'last_reply_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupportTicket $ticket): void {
            $ticket->number ??= static::newNumber();
        });
    }

    public static function newNumber(): string
    {
        do {
            $number = 'TKT-'.random_int(100000, 999999);
        } while (static::query()->where('number', $number)->exists());

        return $number;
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

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    /** @return HasMany<SupportTicketReply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->oldest()->oldest('id');
    }

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }
}
