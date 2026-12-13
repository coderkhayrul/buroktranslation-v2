<?php

declare(strict_types=1);

namespace App\Enums;

/** Business events that can send an email and/or SMS. */
enum NotificationEvent: string
{
    case OrderPlaced = 'order_placed';
    case OrderDelivered = 'order_delivered';
    case LinguistAssigned = 'linguist_assigned';

    public function label(): string
    {
        return match ($this) {
            self::OrderPlaced => 'Order placed',
            self::OrderDelivered => 'Order delivered',
            self::LinguistAssigned => 'Linguist assigned',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::OrderPlaced => 'A customer completes checkout.',
            self::OrderDelivered => 'The finished translation is delivered.',
            self::LinguistAssigned => 'A linguist is assigned to an order.',
        };
    }

    /** Email recipients this event can notify, as notifications setting suffixes. */
    public function emailAudiences(): array
    {
        return match ($this) {
            self::LinguistAssigned => ['customer', 'admin', 'linguist'],
            default => ['customer', 'admin'],
        };
    }
}
