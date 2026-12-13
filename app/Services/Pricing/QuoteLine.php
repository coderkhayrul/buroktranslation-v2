<?php

declare(strict_types=1);

namespace App\Services\Pricing;

final readonly class QuoteLine
{
    public function __construct(
        public string $key,
        public string $label,
        public int $amountCents,
        public ?string $note = null,
    ) {}
}
