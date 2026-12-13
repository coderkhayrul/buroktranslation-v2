<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\PromoCode;

/** Outcome of checking a promo code against an order subtotal. */
final readonly class PromoResult
{
    private function __construct(
        public string $code,
        public bool $applied,
        public string $message,
        public int $discountCents = 0,
        public ?PromoCode $promo = null,
    ) {}

    public static function applied(PromoCode $promo, int $discountCents, string $message): self
    {
        return new self($promo->code, true, $message, $discountCents, $promo);
    }

    public static function rejected(string $code, string $message): self
    {
        return new self($code, false, $message);
    }
}
