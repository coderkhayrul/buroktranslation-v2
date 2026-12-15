<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * pending_payment -> received (paid) -> files_checked -> translating -> in_review -> delivered
 * Revisions send in_review / delivered back to translating. Anything not delivered can be cancelled.
 * The five steps after payment are the five stages on the public tracking page.
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Received = 'received';
    case FilesChecked = 'files_checked';
    case Translating = 'translating';
    case InReview = 'in_review';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::Received => 'Received',
            self::FilesChecked => 'Files checked',
            self::Translating => 'Translating',
            self::InReview => 'In review',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::PendingPayment => 's-off',
            self::Received, self::FilesChecked => 's-new',
            self::Translating => 's-progress',
            self::InReview => 's-review',
            self::Delivered => 's-done',
            self::Cancelled => 's-late',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PendingPayment => 'fa-hourglass-half',
            self::Received => 'fa-inbox',
            self::FilesChecked => 'fa-list-check',
            self::Translating => 'fa-language',
            self::InReview => 'fa-user-check',
            self::Delivered => 'fa-file-circle-check',
            self::Cancelled => 'fa-ban',
        };
    }

    /** Paid and not finished: work can happen on it. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Received, self::FilesChecked, self::Translating, self::InReview], true);
    }

    /** The next step in the pipeline an admin can move the order to by hand. */
    public function next(): ?self
    {
        return match ($this) {
            self::Received => self::FilesChecked,
            self::FilesChecked => self::Translating,
            self::Translating => self::InReview,
            default => null, // delivering has its own action (choose the files to release)
        };
    }

    /** Position on the public timeline (0-4), or null when not on it. */
    public function stage(): ?int
    {
        return match ($this) {
            self::Received => 0,
            self::FilesChecked => 1,
            self::Translating => 2,
            self::InReview => 3,
            self::Delivered => 4,
            default => null,
        };
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_map(fn (self $s): string => $s->value, array_filter(self::cases(), fn (self $s): bool => $s->isOpen()));
    }
}
