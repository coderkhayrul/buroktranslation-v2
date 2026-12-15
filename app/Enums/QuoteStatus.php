<?php

declare(strict_types=1);

namespace App\Enums;

/** draft -> sent -> accepted (an order was created from it); draft/sent -> cancelled. A sent quote past valid_until is expired. */
enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::Accepted => 'Accepted',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 's-off',
            self::Sent => 's-new',
            self::Accepted => 's-done',
            self::Cancelled => 's-late',
        };
    }
}
