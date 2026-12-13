<?php

declare(strict_types=1);

namespace App\Services\Payments;

/** What a driver needs to start one payment. The amount always comes from the order, never from the customer. */
final readonly class CheckoutRequest
{
    public function __construct(
        public string $paymentUuid,
        public string $orderNumber,
        public int $amountCents,
        public string $currency,
        public string $description,
        public string $customerEmail,
        public string $returnUrl,
        public string $cancelUrl,
        public string $idempotencyKey,
    ) {}
}
