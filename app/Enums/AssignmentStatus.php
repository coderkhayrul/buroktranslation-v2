<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * offered -> accepted -> in_progress -> delivered -> completed
 *                                         delivered -> revision_requested -> delivered ...
 * offered -> declined; anything not completed -> cancelled (admin).
 */
enum AssignmentStatus: string
{
    case Offered = 'offered';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case RevisionRequested = 'revision_requested';
    case Completed = 'completed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Offered => 'New offer',
            self::Accepted => 'Accepted',
            self::InProgress => 'In progress',
            self::Delivered => 'Delivered',
            self::RevisionRequested => 'Revision requested',
            self::Completed => 'Completed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Offered => 's-new',
            self::Accepted, self::InProgress => 's-progress',
            self::Delivered => 's-review',
            self::RevisionRequested => 's-late',
            self::Completed => 's-done',
            self::Declined, self::Cancelled => 's-off',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Offered => 'fa-envelope-open-text',
            self::Accepted => 'fa-handshake',
            self::InProgress => 'fa-pen-nib',
            self::Delivered => 'fa-paper-plane',
            self::RevisionRequested => 'fa-rotate-left',
            self::Completed => 'fa-circle-check',
            self::Declined, self::Cancelled => 'fa-ban',
        };
    }

    /** Still on the linguist's desk (counts against capacity). */
    public function isActive(): bool
    {
        return in_array($this, [self::Offered, self::Accepted, self::InProgress, self::Delivered, self::RevisionRequested], true);
    }

    /** The linguist may upload translated files and certificates. */
    public function acceptsUploads(): bool
    {
        return in_array($this, [self::InProgress, self::RevisionRequested], true);
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return array_values(array_map(fn (self $s): string => $s->value, array_filter(self::cases(), fn (self $s): bool => $s->isActive())));
    }
}
