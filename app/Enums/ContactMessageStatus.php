<?php

declare(strict_types=1);

namespace App\Enums;

/** Contact-form inquiries. */
enum ContactMessageStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Read => 'Read',
            self::Replied => 'Replied',
            self::Archived => 'Archived',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 's-new',
            self::Read => 's-progress',
            self::Replied => 's-done',
            self::Archived => 's-off',
        };
    }
}
