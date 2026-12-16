<?php

declare(strict_types=1);

namespace App\Enums;

/** The three kinds of CMS page, each with its own public URL prefix. */
enum CmsPageType: string
{
    case Page = 'page';
    case UseCase = 'use_case';
    case Industry = 'industry';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Page',
            self::UseCase => 'Use case',
            self::Industry => 'Industry',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Page => 'Pages',
            self::UseCase => 'Use cases',
            self::Industry => 'Industries',
        };
    }

    /** Public path for a slug: /about, /use-cases/immigration, /industries/legal. */
    public function path(string $slug): string
    {
        return match ($this) {
            self::Page => '/'.$slug,
            self::UseCase => '/use-cases/'.$slug,
            self::Industry => '/industries/'.$slug,
        };
    }
}
