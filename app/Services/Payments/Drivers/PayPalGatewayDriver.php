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
use App\Services\Pricing\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PayPal Checkout (Orders v2) over PayPal's REST API, no SDK: create the order,
 * send the customer to approve it, capture it when they return.
 * Docs: https://developer.paypal.com/docs/api/orders/v2/
 */
final class PayPalGatewayDriver implements PaymentGatewayInterface
{
    public function __construct(private readonly GatewayConfig $config) {}

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::PayPal;
    }

    public function config(): GatewayConfig
    {
        return $this->config;
    }

    public function startCheckout(CheckoutRequest $request): GatewayCheckout
    {
        $response = $this->send('start', fn (): Response => $this->http($request->idempotencyKey)->post($this->base().'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $request->paymentUuid,
                'custom_id' => $request->paymentUuid,
                'description' => mb_substr($request->description, 0, 127),
                'amount' => ['currency_code' => $request->currency, 'value' => Money::format($request->amountCents)],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'return_url' => $request->returnUrl,
                'cancel_url' => $request->cancelUrl,
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
            ]]],
        ]));

        $links = collect((array) $response->json('links', []));
        $approve = $links->firstWhere('rel', 'payer-action')['href']
            ?? $links->firstWhere('rel', 'approve')['href']
            ?? throw new PaymentException('PayPal did not return a payment page. Please try again.');

        return new GatewayCheckout(PaymentStatus::Pending, (string) $response->json('id'), (string) $approve);
    }

    public function confirm(Payment $payment, array $query): ?GatewayCharge
    {
        // PayPal sends the order id back as "token": only the order we created may be captured.
        if (($query['token'] ?? null) !== $payment->gateway_reference) {
            return null;
        }

        $orderUrl = $this->base().'/v2/checkout/orders/'.rawurlencode((string) $payment->gateway_reference);

        try {
            $order = $this->send('capture', fn (): Response => $this->http('capture-'.$payment->uuid)->withBody('{}', 'application/json')->post($orderUrl.'/capture'))->json();
        } catch (PaymentException) {
            // Already captured by an earlier visit or a retry: read the order instead.
            $order = $this->send('confirm', fn (): Response => $this->http()->get($orderUrl))->json();
        }

        return $this->chargeFromOrder((array) $order);
    }

    public function refundsManually(): bool
    {
        return false;
    }

    public function refund(Payment $payment, int $amountCents, string $idempotencyKey, string $reason): GatewayRefund
    {
        if ($payment->gateway_payment_id === null) {
            throw new PaymentException('This PayPal payment has no capture reference, so it cannot be refunded here.');
        }

        $url = $this->base().'/v2/payments/captures/'.rawurlencode($payment->gateway_payment_id).'/refund';
        $response = $this->send('refund', fn (): Response => $this->http($idempotencyKey)->post($url, [
            'amount' => ['currency_code' => $payment->currency, 'value' => Money::format($amountCents)],
            'note_to_payer' => mb_substr($reason, 0, 255),
        ]));

        return new GatewayRefund($this->refundStatus((string) $response->json('status')), (string) $response->json('id'));
    }

    public function parseWebhook(Request $request): WebhookEvent
    {
        $event = json_decode($request->getContent(), true);
        $headers = [
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
        ];

        if (! is_array($event) || ! isset($event['id'], $event['event_type']) || in_array(null, $headers, true) || $this->config->get('webhook_id') === null) {
            throw new InvalidWebhookSignature('PayPal webhook is missing its signature headers.');
        }

        // PayPal checks the signature and its certificate itself (verify-webhook-signature API).
        try {
            $verified = $this->http()->post($this->base().'/v1/notifications/verify-webhook-signature', [
                ...$headers,
                'webhook_id' => $this->config->get('webhook_id'),
                'webhook_event' => $event,
            ])->json('verification_status');
        } catch (ConnectionException|PaymentException) {
            $verified = null;
        }

        if ($verified !== 'SUCCESS') {
            throw new InvalidWebhookSignature('PayPal signature check failed.');
        }

        $id = (string) $event['id'];
        $type = (string) $event['event_type'];
        $resource = (array) ($event['resource'] ?? []);
        $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;

        return match ($type) {
            'PAYMENT.CAPTURE.COMPLETED' => new WebhookEvent($id, $type, WebhookEvent::PAYMENT_SUCCEEDED, $orderId, $this->chargeFromCapture($resource)),
            'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => new WebhookEvent($id, $type, WebhookEvent::PAYMENT_FAILED, $orderId, failureReason: 'PayPal declined the payment.'),
            'PAYMENT.CAPTURE.REFUNDED' => ($resource['status'] ?? '') === 'COMPLETED'
                ? new WebhookEvent($id, $type, WebhookEvent::REFUND_SUCCEEDED, (string) ($resource['id'] ?? ''))
                : WebhookEvent::ignored($id, $type),
            default => WebhookEvent::ignored($id, $type),
        };
    }

    /** @param array<string, mixed> $order */
    private function chargeFromOrder(array $order): ?GatewayCharge
    {
        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? null;

        return match (true) {
            is_array($capture) => $this->chargeFromCapture($capture),
            ($order['status'] ?? '') === 'VOIDED' => GatewayCharge::failed('The PayPal payment was cancelled.'),
            default => null,
        };
    }

    /** @param array<string, mixed> $capture */
    private function chargeFromCapture(array $capture): ?GatewayCharge
    {
        return match ($capture['status'] ?? '') {
            'COMPLETED' => new GatewayCharge(
                succeeded: true,
                paymentId: (string) ($capture['id'] ?? ''),
                amountCents: isset($capture['amount']['value']) ? Money::toCents((string) $capture['amount']['value']) : null,
                currency: $capture['amount']['currency_code'] ?? null,
            ),
            'DECLINED', 'FAILED' => GatewayCharge::failed('PayPal declined the payment.'),
            default => null, // PENDING: PayPal confirms later by webhook
        };
    }

    private function refundStatus(string $status): RefundStatus
    {
        return match ($status) {
            'COMPLETED' => RefundStatus::Succeeded,
            'CANCELLED', 'FAILED' => RefundStatus::Failed,
            default => RefundStatus::Processing,
        };
    }

    private function base(): string
    {
        return $this->config->mode === GatewayMode::Live ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    /** OAuth access token, cached until shortly before it expires. */
    private function token(): string
    {
        $clientId = $this->config->get('client_id');
        $secret = $this->config->get('client_secret');

        if ($clientId === null || $secret === null) {
            throw new PaymentException('PayPal is not set up yet.');
        }

        $key = 'payments.paypal.token.'.$this->config->mode->value.'.'.hash('sha256', $clientId.$secret);
        $cached = Cache::get($key);

        if (is_string($cached)) {
            return $cached;
        }

        $response = $this->send('token', fn (): Response => Http::asForm()->withBasicAuth($clientId, $secret)->timeout(15)
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']));
        $token = (string) $response->json('access_token');
        Cache::put($key, $token, max(60, (int) $response->json('expires_in', 600) - 120));

        return $token;
    }

    private function http(?string $requestId = null): PendingRequest
    {
        return Http::withToken($this->token())
            ->acceptJson()
            ->timeout((int) config('payments.http_timeout', 20))
            ->connectTimeout(10)
            ->when($requestId !== null, fn (PendingRequest $http): PendingRequest => $http->withHeaders(['PayPal-Request-Id' => $requestId]));
    }

    /** @param callable(): Response $call */
    private function send(string $action, callable $call): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            Log::warning('PayPal could not be reached.', ['action' => $action, 'error' => $e->getMessage()]);

            throw new PaymentException('PayPal could not be reached. Please try again.', previous: $e);
        }

        if ($response->failed()) {
            Log::warning('PayPal request failed.', ['action' => $action, 'status' => $response->status(), 'name' => $response->json('name'), 'issue' => $response->json('details.0.issue')]);

            throw new PaymentException($action === 'refund'
                ? 'PayPal refused the refund: '.($response->json('details.0.description') ?? $response->json('message') ?? 'unknown error')
                : 'The PayPal payment could not be completed. Please try again or choose another payment method.');
        }

        return $response;
    }
}
