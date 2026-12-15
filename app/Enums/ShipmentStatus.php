<?php

declare(strict_types=1);

namespace App\Enums;

/** pending (waiting for the translation) -> ready (printed) -> shipped -> delivered; exception at any point after shipping. */
enum ShipmentStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Exception = 'exception';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for translation',
            self::Ready => 'Ready to ship',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Exception => 'Problem',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 's-off',
            self::Ready => 's-new',
            self::Shipped => 's-progress',
            self::Delivered => 's-done',
            self::Exception => 's-late',
            self::Cancelled => 's-off',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'fa-hourglass-half',
            self::Ready => 'fa-box',
            self::Shipped => 'fa-truck-fast',
            self::Delivered => 'fa-house-circle-check',
            self::Exception => 'fa-triangle-exclamation',
            self::Cancelled => 'fa-ban',
        };
    }
}
