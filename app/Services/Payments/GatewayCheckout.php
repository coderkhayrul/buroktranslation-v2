<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

/** A started payment: where to send the customer, or what to tell them. */
final readonly class GatewayCheckout
{
    /** @param array<string, mixed>|null $instructions */
    public function __construct(
        public PaymentStatus $status,
        public string $reference,
        public ?string $redirectUrl = null,
        public ?array $instructions = null,
    ) {}
}
