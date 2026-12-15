<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ServiceType;
use App\Enums\ShippingMethod;

/** What a customer asks a price for. Built from validated input (see QuoteRequest). */
final readonly class QuoteInput
{
    public function __construct(
        public ServiceType $service,
        public int $pages = 1,
        public int $words = 0,
        public bool $rush = false,
        public bool $notarization = false,
        public bool $apostille = false,
        public bool $printedCopy = false,
        public ?string $promoCode = null,
        public ShippingMethod $shippingMethod = ShippingMethod::Priority,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            service: ServiceType::from((string) $data['service']),
            pages: (int) ($data['pages'] ?? 1),
            words: (int) ($data['words'] ?? 0),
            rush: (bool) ($data['rush'] ?? false),
            notarization: (bool) ($data['notarization'] ?? false),
            apostille: (bool) ($data['apostille'] ?? false),
            printedCopy: (bool) ($data['printed_copy'] ?? false),
            promoCode: filled($data['promo_code'] ?? null) ? (string) $data['promo_code'] : null,
            shippingMethod: ShippingMethod::tryFrom((string) ($data['shipping_method'] ?? '')) ?? ShippingMethod::Priority,
        );
    }
}
