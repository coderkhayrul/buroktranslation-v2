<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ServiceType;

/** A priced order: one line per charge, then subtotal, discount and total, all in cents. */
final readonly class Quote
{
    public const CURRENCY = 'USD';

    /** @param list<QuoteLine> $lines */
    public function __construct(
        public ServiceType $service,
        public int $quantity,
        public array $lines,
        public int $subtotalCents,
        public int $discountCents,
        public int $totalCents,
        public bool $minimumApplied,
        public ?PromoResult $promo,
    ) {}
}
