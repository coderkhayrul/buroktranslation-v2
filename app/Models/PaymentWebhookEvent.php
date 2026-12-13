<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Records each handled webhook event id so a resent event is not applied twice. */
class PaymentWebhookEvent extends Model
{
    protected $fillable = ['gateway', 'event_id', 'type', 'payment_id'];
}
