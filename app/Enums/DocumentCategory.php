<?php

declare(strict_types=1);

namespace App\Enums;

/** Document groups, as filtered on the public "By document" page. */
enum DocumentCategory: string
{
    case Civil = 'civil';
    case Education = 'education';
    case Identity = 'identity';
    case Legal = 'legal';
    case Financial = 'financial';
    case Medical = 'medical';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Civil => 'Personal and civil',
            self::Education => 'Education',
            self::Identity => 'Identity and immigration',
            self::Legal => 'Legal',
            self::Financial => 'Financial',
            self::Medical => 'Medical',
            self::Business => 'Business',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Civil => 'fa-people-roof',
            self::Education => 'fa-graduation-cap',
            self::Identity => 'fa-passport',
            self::Legal => 'fa-scale-balanced',
            self::Financial => 'fa-building-columns',
            self::Medical => 'fa-stethoscope',
            self::Business => 'fa-briefcase',
        };
    }
}
