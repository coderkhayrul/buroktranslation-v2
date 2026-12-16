<?php

declare(strict_types=1);

namespace App\Enums;

/** Pages and blog posts: drafts are never public. */
enum ContentStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 's-off',
            self::Published => 's-done',
        };
    }
}
