<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\GatewayMode;

/** Saved settings for one gateway in its current mode. */
final readonly class GatewayConfig
{
    /** @param array<string, ?string> $credentials keys without the "{gateway}_{mode}_" prefix */
    public function __construct(
        public bool $enabled,
        public GatewayMode $mode,
        public array $credentials,
        public array $required,
    ) {}

    public function get(string $key): ?string
    {
        $value = $this->credentials[$key] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }

    public function isComplete(): bool
    {
        foreach ($this->required as $key) {
            if ($this->get($key) === null) {
                return false;
            }
        }

        return true;
    }
}
