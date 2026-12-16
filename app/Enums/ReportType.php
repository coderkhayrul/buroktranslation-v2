<?php

declare(strict_types=1);

namespace App\Enums;

/** The admin reports. Each needs the permission of the data it shows. */
enum ReportType: string
{
    case Financial = 'financial';
    case Volume = 'volume';
    case Turnaround = 'turnaround';
    case Payouts = 'payouts';

    public function label(): string
    {
        return match ($this) {
            self::Financial => 'Financial revenue',
            self::Volume => 'Order volume',
            self::Turnaround => 'Turnaround performance',
            self::Payouts => 'Linguist payouts',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Financial => 'Money taken, discounts given and refunds paid out, by period.',
            self::Volume => 'Orders placed, paid, delivered and cancelled, with pages and words.',
            self::Turnaround => 'How fast orders are delivered and how many meet their deadline.',
            self::Payouts => 'What each linguist earned from approved jobs and what has been paid.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Financial => 'fa-dollar-sign',
            self::Volume => 'fa-cart-shopping',
            self::Turnaround => 'fa-stopwatch',
            self::Payouts => 'fa-money-bill-transfer',
        };
    }

    public function permission(): AdminPermission
    {
        return match ($this) {
            self::Financial => AdminPermission::PaymentsView,
            self::Volume, self::Turnaround => AdminPermission::OrdersView,
            self::Payouts => AdminPermission::LinguistsView, // same as the payouts list (LinguistPayoutPolicy::viewAny)
        };
    }
}
