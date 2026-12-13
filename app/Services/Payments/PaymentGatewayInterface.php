<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentGateway;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * A payment provider. Drivers only talk to the provider; all state changes,
 * amount checks and idempotency live in PaymentService.
 */
interface PaymentGatewayInterface
{
    public function gateway(): PaymentGateway;

    public function config(): GatewayConfig;

    /**
     * Start a payment. Must be safe to call again with the same idempotency key
     * (the provider returns the same checkout instead of creating a second one).
     *
     * @throws PaymentException
     */
    public function startCheckout(CheckoutRequest $request): GatewayCheckout;

    /**
     * The customer came back from the provider: finish the payment if needed and report its state.
     * Null when it is not finished yet.
     *
     * @param  array<string, mixed>  $query  the return URL's query string
     *
     * @throws PaymentException
     */
    public function confirm(Payment $payment, array $query): ?GatewayCharge;

    /** True when refunds are sent by hand (an admin records the transfer). */
    public function refundsManually(): bool;

    /** @throws PaymentException */
    public function refund(Payment $payment, int $amountCents, string $idempotencyKey, string $reason): GatewayRefund;

    /**
     * Verify a webhook's signature and translate it.
     *
     * @throws InvalidWebhookSignature
     */
    public function parseWebhook(Request $request): WebhookEvent;
}
