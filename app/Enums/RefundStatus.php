<?php

declare(strict_types=1);

namespace App\Enums;

enum RefundStatus: string
{
    case Requested = 'requested';   // waiting for an admin decision
    case Processing = 'processing'; // approved, sent to the gateway, not confirmed yet
    case Succeeded = 'succeeded';
    case Rejected = 'rejected';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Processing => 'Processing',
            self::Succeeded => 'Refunded',
            self::Rejected => 'Rejected',
            self::Failed => 'Failed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Requested => 's-new',
            self::Processing => 's-progress',
            self::Succeeded => 's-done',
            self::Rejected => 's-off',
            self::Failed => 's-late',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Requested => 'fa-inbox',
            self::Processing => 'fa-hourglass-half',
            self::Succeeded => 'fa-circle-check',
            self::Rejected => 'fa-ban',
            self::Failed => 'fa-circle-xmark',
        };
    }

    /** Money is set aside for these: it counts against what is still refundable. */
    public function holdsAmount(): bool
    {
        return in_array($this, [self::Requested, self::Processing, self::Succeeded], true);
    }
}
