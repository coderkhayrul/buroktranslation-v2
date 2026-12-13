<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case AwaitingTransfer = 'awaiting_transfer';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::AwaitingTransfer => 'Awaiting transfer',
            self::Paid => 'Paid',
            self::PartiallyRefunded => 'Partly refunded',
            self::Refunded => 'Refunded',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Unpaid => 's-off',
            self::AwaitingTransfer => 's-new',
            self::Paid => 's-done',
            self::PartiallyRefunded => 's-review',
            self::Refunded => 's-late',
        };
    }
}
