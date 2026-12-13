<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\GatewayMode;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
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
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout (hosted payment page) over Stripe's REST API, no SDK.
 * Docs: https://docs.stripe.com/api/checkout/sessions and https://docs.stripe.com/webhooks#verify-manually
 */
final class StripeGatewayDriver implements PaymentGatewayInterface
{
    private const API = 'https://api.stripe.com/v1';

    public function __construct(private readonly GatewayConfig $config) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::Stripe;
    }

    public function config(): GatewayConfig
    {
        return $this->config;
    }

    public function startCheckout(CheckoutRequest $request): GatewayCheckout
    {
        $metadata = ['payment_uuid' => $request->paymentUuid, 'order' => $request->orderNumber];

        $response = $this->send('start', fn (): Response => $this->http($request->idempotencyKey)->asForm()->post(self::API.'/checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => $request->paymentUuid,
            'customer_email' => $request->customerEmail,
            'success_url' => $request->returnUrl.(str_contains($request->returnUrl, '?') ? '&' : '?').'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $request->cancelUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($request->currency),
                    'unit_amount' => $request->amountCents,
                    'product_data' => ['name' => $request->description],
                ],
            ]],
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
        ]));

        return new GatewayCheckout(PaymentStatus::Pending, (string) $response->json('id'), (string) $response->json('url'));
    }

    public function confirm(Payment $payment, array $query): ?GatewayCharge
    {
        $url = self::API.'/checkout/sessions/'.rawurlencode((string) $payment->gateway_reference);

        return $this->chargeFromSession((array) $this->send('confirm', fn (): Response => $this->http()->get($url))->json());
    }

    public function refundsManually(): bool
    {
        return false;
    }

    public function refund(Payment $payment, int $amountCents, string $idempotencyKey, string $reason): GatewayRefund
    {
        if ($payment->gateway_payment_id === null) {
            throw new PaymentException('This card payment has no Stripe payment reference, so it cannot be refunded here.');
        }

        $response = $this->send('refund', fn (): Response => $this->http($idempotencyKey)->asForm()->post(self::API.'/refunds', [
            'payment_intent' => $payment->gateway_payment_id,
            'amount' => $amountCents,
            'reason' => 'requested_by_customer',
            'metadata' => ['refund_uuid' => $idempotencyKey],
        ]));

        return new GatewayRefund($this->refundStatus((string) $response->json('status')), (string) $response->json('id'), $response->json('failure_reason'));
    }

    public function parseWebhook(Request $request): WebhookEvent
    {
        $payload = $request->getContent();
        $secret = $this->config->get('webhook_secret');

        if ($secret === null || ! $this->validSignature($payload, (string) $request->header('Stripe-Signature'), $secret)) {
            throw new InvalidWebhookSignature('Stripe signature check failed.');
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! isset($event['id'], $event['type'])) {
            throw new InvalidWebhookSignature('Stripe event is not valid JSON.');
        }

        $id = (string) $event['id'];
        $type = (string) $event['type'];
        $object = (array) ($event['data']['object'] ?? []);
        $reference = (string) ($object['id'] ?? '');

        // A test-mode event must never change a live payment, and the other way round.
        if (($event['livemode'] ?? null) !== ($this->config->mode === GatewayMode::Live)) {
            return WebhookEvent::ignored($id, $type);
        }

        return match ($type) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => ($object['payment_status'] ?? '') === 'paid'
                ? new WebhookEvent($id, $type, WebhookEvent::PAYMENT_SUCCEEDED, $reference, $this->chargeFromSession($object))
                : WebhookEvent::ignored($id, $type),
            'checkout.session.async_payment_failed' => new WebhookEvent($id, $type, WebhookEvent::PAYMENT_FAILED, $reference, failureReason: 'The payment failed.'),
            'checkout.session.expired' => new WebhookEvent($id, $type, WebhookEvent::PAYMENT_FAILED, $reference, failureReason: 'The checkout expired before payment.'),
            'refund.updated', 'refund.failed' => match ($this->refundStatus((string) ($object['status'] ?? ''))) {
                RefundStatus::Succeeded => new WebhookEvent($id, $type, WebhookEvent::REFUND_SUCCEEDED, $reference),
                RefundStatus::Failed => new WebhookEvent($id, $type, WebhookEvent::REFUND_FAILED, $reference, failureReason: (string) ($object['failure_reason'] ?? 'Stripe could not complete the refund.')),
                default => WebhookEvent::ignored($id, $type),
            },
            default => WebhookEvent::ignored($id, $type),
        };
    }

    /** "t=timestamp,v1=hmac[,v1=...]": HMAC-SHA256 of "timestamp.payload", inside the tolerance window. */
    private function validSignature(string $payload, string $header, string $secret): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs(time() - $timestamp) > (int) config('payments.webhook_tolerance_seconds', 300)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $session */
    private function chargeFromSession(array $session): ?GatewayCharge
    {
        $intent = $session['payment_intent'] ?? null;

        return match (true) {
            ($session['payment_status'] ?? '') === 'paid' => new GatewayCharge(
                succeeded: true,
                paymentId: is_array($intent) ? ($intent['id'] ?? null) : $intent,
                amountCents: isset($session['amount_total']) ? (int) $session['amount_total'] : null,
                currency: isset($session['currency']) ? strtoupper((string) $session['currency']) : null,
            ),
            ($session['status'] ?? '') === 'expired' => GatewayCharge::failed('The checkout expired before payment.'),
            default => null,
        };
    }

    private function refundStatus(string $status): RefundStatus
    {
        return match ($status) {
            'succeeded' => RefundStatus::Succeeded,
            'failed', 'canceled' => RefundStatus::Failed,
            default => RefundStatus::Processing, // pending, requires_action
        };
    }

    private function http(?string $idempotencyKey = null): PendingRequest
    {
        $secret = $this->config->get('secret_key') ?? throw new PaymentException('Card payments are not set up yet.');

        return Http::withToken($secret)
            ->acceptJson()
            ->timeout((int) config('payments.http_timeout', 20))
            ->connectTimeout(10)
            ->when($idempotencyKey !== null, fn (PendingRequest $http): PendingRequest => $http->withHeaders(['Idempotency-Key' => $idempotencyKey]));
    }

    /** @param callable(): Response $call */
    private function send(string $action, callable $call): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            Log::warning('Stripe could not be reached.', ['action' => $action, 'error' => $e->getMessage()]);

            throw new PaymentException('The card payment service could not be reached. Please try again.', previous: $e);
        }

        if ($response->failed()) {
            // Stripe's error code and message only; never the request, which holds the key.
            Log::warning('Stripe request failed.', ['action' => $action, 'status' => $response->status(), 'code' => $response->json('error.code'), 'message' => $response->json('error.message')]);

            throw new PaymentException($action === 'refund'
                ? 'Stripe refused the refund: '.($response->json('error.message') ?? 'unknown error')
                : 'The card payment could not be started. Please try again or choose another payment method.');
        }

        return $response;
    }
}
