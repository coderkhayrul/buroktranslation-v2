<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';                    // sent to the gateway, customer has not finished
    case AwaitingTransfer = 'awaiting_transfer'; // bank transfer: waiting for the money
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case NeedsReview = 'needs_review';           // the gateway reported a different amount or currency

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::AwaitingTransfer => 'Awaiting transfer',
            self::Succeeded => 'Paid',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::NeedsReview => 'Needs review',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 's-progress',
            self::AwaitingTransfer => 's-new',
            self::Succeeded => 's-done',
            self::Failed => 's-late',
            self::Cancelled => 's-off',
            self::NeedsReview => 's-review',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'fa-hourglass-half',
            self::AwaitingTransfer => 'fa-building-columns',
            self::Succeeded => 'fa-circle-check',
            self::Failed => 'fa-circle-xmark',
            self::Cancelled => 'fa-ban',
            self::NeedsReview => 'fa-triangle-exclamation',
        };
    }

    /** Still waiting for money: can become paid. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::AwaitingTransfer], true);
    }
}
