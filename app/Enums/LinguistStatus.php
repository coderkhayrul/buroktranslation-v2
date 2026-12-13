<?php

declare(strict_types=1);

namespace App\Enums;

enum LinguistStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Approved => 'Approved',
            self::Suspended => 'Suspended',
        };
    }

    /** Status pill class from admin.css. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 's-new',
            self::Approved => 's-done',
            self::Suspended => 's-late',
        };
    }
}
