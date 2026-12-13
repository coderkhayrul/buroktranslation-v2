<?php

declare(strict_types=1);

namespace App\Enums;

enum Specialization: string
{
    case Immigration = 'immigration';
    case Legal = 'legal';
    case Medical = 'medical';
    case Academic = 'academic';
    case Financial = 'financial';
    case Technical = 'technical';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @param list<string>|null $values */
    public static function labels(?array $values): string
    {
        return collect($values ?? [])->map(fn (string $v): string => self::tryFrom($v)?->label() ?? $v)->implode(', ');
    }
}
