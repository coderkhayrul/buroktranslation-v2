<?php

declare(strict_types=1);

namespace App\Enums;

enum GatewayMode: string
{
    case Sandbox = 'sandbox';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Sandbox => 'Sandbox (test)',
            self::Live => 'Live',
        };
    }
}
