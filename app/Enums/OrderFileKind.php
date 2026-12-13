<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderFileKind: string
{
    case Source = 'source';
    case Translation = 'translation';
    case Certificate = 'certificate';

    public function label(): string
    {
        return match ($this) {
            self::Source => 'Source file',
            self::Translation => 'Translation',
            self::Certificate => 'Certificate',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Source => 'fa-file-lines',
            self::Translation => 'fa-language',
            self::Certificate => 'fa-stamp',
        };
    }
}
