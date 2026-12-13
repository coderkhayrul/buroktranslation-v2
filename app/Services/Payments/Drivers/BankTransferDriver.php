<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\CheckoutRequest;
use App\Services\Payments\GatewayCharge;
use App\Services\Payments\GatewayCheckout;
use App\Services\Payments\GatewayConfig;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\InvalidWebhookSignature;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayInterface;
use App\Services\Payments\WebhookEvent;
use App\Services\Pricing\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Bank transfer: the customer gets the account details and a reference to quote.
 * An admin confirms the money arrived (Payments -> Verify transfer) and records refunds by hand.
 */
final class BankTransferDriver implements PaymentGatewayInterface
{
    public function __construct(private readonly GatewayConfig $config) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::BankTransfer;
    }

    public function config(): GatewayConfig
    {
        return $this->config;
    }

    public function startCheckout(CheckoutRequest $request): GatewayCheckout
    {
        // The order number plus a short code, so each attempt has its own reference to match on statements.
        $reference = $request->orderNumber.'-'.Str::upper(Str::random(4));

        return new GatewayCheckout(PaymentStatus::AwaitingTransfer, $reference, null, array_filter([
            'amount' => Money::display($request->amountCents),
            'currency' => $request->currency,
            'reference' => $reference,
            'account_name' => $this->config->get('account_name'),
            'bank_name' => $this->config->get('name'),
            'account_number' => $this->config->get('account_number'),
            'routing_number' => $this->config->get('routing_number'),
            'swift' => $this->config->get('swift'),
            'iban' => $this->config->get('iban'),
            'notes' => $this->config->get('instructions'),
            'pay_within_days' => max(1, (int) ($this->config->get('payment_days') ?? 7)),
        ], fn (mixed $value): bool => $value !== null));
    }

    public function confirm(Payment $payment, array $query): ?GatewayCharge
    {
        return null; // confirmed by an admin, never by the customer
    }

    public function refundsManually(): bool
    {
        return true;
    }

    public function refund(Payment $payment, int $amountCents, string $idempotencyKey, string $reason): GatewayRefund
    {
        throw new PaymentException('Bank transfer refunds are sent by hand. Record the transfer reference instead.');
    }

    public function parseWebhook(Request $request): WebhookEvent
    {
        throw new InvalidWebhookSignature('Bank transfers have no webhooks.');
    }
}
