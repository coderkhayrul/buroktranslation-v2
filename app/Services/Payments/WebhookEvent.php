<?php

declare(strict_types=1);

namespace App\Services\Payments;

/** A verified webhook, reduced to what PaymentService acts on. */
final readonly class WebhookEvent
{
    public const PAYMENT_SUCCEEDED = 'payment_succeeded';
    public const PAYMENT_FAILED = 'payment_failed';
    public const REFUND_SUCCEEDED = 'refund_succeeded';
    public const REFUND_FAILED = 'refund_failed';
    public const IGNORED = 'ignored';

    public function __construct(
        public string $id,
        public string $gatewayType,     // the gateway's own event name, for the log
        public string $action,          // one of the constants above
        public ?string $reference = null, // payments.gateway_reference or refunds.gateway_reference
        public ?GatewayCharge $charge = null,
        public ?string $failureReason = null,
    ) {}

    public static function ignored(string $id, string $type): self
    {
        return new self($id, $type, self::IGNORED);
    }
}
