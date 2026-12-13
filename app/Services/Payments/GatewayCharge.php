<?php

declare(strict_types=1);

namespace App\Services\Payments;

/** What the gateway says happened to a payment (from a return visit or a webhook). */
final readonly class GatewayCharge
{
    public function __construct(
        public bool $succeeded,
        public ?string $paymentId = null,
        public ?int $amountCents = null,
        public ?string $currency = null,
        public ?string $failureReason = null,
    ) {}

    public static function failed(string $reason): self
    {
        return new self(false, failureReason: $reason);
    }
}
