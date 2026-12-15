<?php

declare(strict_types=1);

namespace App\Enums;

/** "What is the translation for?" on the order form. */
enum OrderPurpose: string
{
    case Immigration = 'immigration';
    case Academic = 'academic';
    case Legal = 'legal';
    case Business = 'business';
    case Medical = 'medical';
    case Personal = 'personal';

    public function label(): string
    {
        return match ($this) {
            self::Immigration => 'Immigration or USCIS',
            self::Academic => 'University or credential evaluation',
            self::Legal => 'Court or legal matter',
            self::Business => 'Business',
            self::Medical => 'Medical',
            self::Personal => 'Personal use',
        };
    }
}
