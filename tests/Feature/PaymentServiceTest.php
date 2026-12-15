<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InvoiceType;
use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Admin;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Role;
use App\Models\User;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use App\Services\Settings\SettingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Admin\AdminTestCase;

class PaymentServiceTest extends AdminTestCase
{
    private const STRIPE_SECRET = 'sk_test_abc123';
    private const STRIPE_WHSEC = 'whsec_testsecret';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    // ---------------------------------------------------------------- Stripe

    public function test_stripe_checkout_is_started_once_per_order_and_amount(): void
    {
        $this->enableStripe();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
        $order = Order::factory()->create(['total_cents' => 4400]);

        $payment = $this->payments()->start($order, PaymentGateway::Stripe);
        $again = $this->payments()->start($order->fresh(), PaymentGateway::Stripe);

        $this->assertTrue($payment->is($again), 'a second click reuses the open payment');
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('cs_test_1', $payment->gateway_reference);
        $this->assertSame(4400, $payment->amount_cents);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('Idempotency-Key', $payment->uuid)
            && $r->hasHeader('Authorization', 'Bearer '.self::STRIPE_SECRET)
            && $r['line_items'][0]['price_data']['unit_amount'] === 4400
            && $r['client_reference_id'] === $payment->uuid);
    }

    public function test_a_gateway_that_is_off_or_incomplete_cannot_be_used(): void
    {
        $order = Order::factory()->create();

        $this->expectException(PaymentException::class);
        $this->payments()->start($order, PaymentGateway::Stripe);
    }

    public function test_paid_and_free_orders_are_not_charged(): void
    {
        $this->enableStripe();
        Http::fake();

        foreach ([Order::factory()->create(['total_cents' => 0]), $this->paidOrder()] as $order) {
            try {
                $this->payments()->start($order, PaymentGateway::Stripe);
                $this->fail('expected a PaymentException');
            } catch (PaymentException) {
                // expected
            }
        }

        Http::assertNothingSent();
    }

    public function test_signed_stripe_webhook_marks_the_order_paid_once(): void
    {
        [$order, $payment] = $this->stripePayment(2200);
        $promo = PromoCode::query()->create(['code' => 'SAVE5', 'discount_type' => 'fixed', 'discount_value' => '5.00', 'is_active' => true]);
        $order->forceFill(['promo_code_id' => $promo->id])->save();

        $event = $this->sessionEvent('evt_1', $payment->gateway_reference, 2200);
        $this->stripeWebhook($event)->assertOk()->assertJson(['received' => true, 'duplicate' => false]);
        $this->stripeWebhook($event)->assertOk()->assertJson(['received' => true, 'duplicate' => true]);

        $payment->refresh();
        $order->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame('pi_123', $payment->gateway_payment_id);
        $this->assertSame(OrderPaymentStatus::Paid, $order->payment_status);
        $this->assertSame(2200, $order->paid_cents);
        $this->assertSame(1, $promo->fresh()->redemptions_count, 'a resent event does not count the promo twice');

        $invoice = Invoice::query()->sole();
        $this->assertSame(InvoiceType::Order, $invoice->type);
        $this->assertSame($invoice->id, $order->invoice_id);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{6}$/', $invoice->number);
    }

    public function test_bad_old_or_wrong_mode_stripe_webhooks_change_nothing(): void
    {
        [$order, $payment] = $this->stripePayment(2200);
        $event = $this->sessionEvent('evt_2', $payment->gateway_reference, 2200);

        $this->stripeWebhook($event, signature: 't='.time().',v1='.str_repeat('0', 64))->assertStatus(400);
        $this->stripeWebhook($event, timestamp: time() - 600)->assertStatus(400);
        $this->stripeWebhook($event, secret: 'whsec_other')->assertStatus(400);
        $this->stripeWebhook([...$event, 'livemode' => true])->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_a_charge_for_the_wrong_amount_is_held_for_review(): void
    {
        [$order, $payment] = $this->stripePayment(2200);

        $this->stripeWebhook($this->sessionEvent('evt_3', $payment->gateway_reference, 100))->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::NeedsReview, $payment->status);
        $this->assertStringContainsString('$1.00', (string) $payment->failure_reason);
        $this->assertSame(OrderPaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(0, Invoice::query()->count());
    }

    public function test_return_from_stripe_reads_the_session_server_side(): void
    {
        [$order, $payment] = $this->stripePayment(2200);
        Http::fake(['api.stripe.com/v1/checkout/sessions/*' => Http::response(['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 2200, 'currency' => 'usd', 'payment_intent' => 'pi_9'])]);

        $this->get(route('payments.return', $payment))->assertRedirect(route('track', ['order' => $payment->order->number]));

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
    }

    // ---------------------------------------------------------------- PayPal

    public function test_paypal_order_is_created_and_captured_on_return(): void
    {
        $this->enablePayPal();
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21', 'expires_in' => 32400]),
            'api-m.sandbox.paypal.com/v2/checkout/orders/*/capture' => Http::response(['id' => 'PP1', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP1', 'status' => 'COMPLETED', 'amount' => ['value' => '44.00', 'currency_code' => 'USD']]]]]]]),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => 'PP1', 'status' => 'PAYER_ACTION_REQUIRED', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP1']]]),
        ]);
        $order = Order::factory()->create(['total_cents' => 4400]);

        $payment = $this->payments()->start($order, PaymentGateway::PayPal);
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=PP1', $payment->checkout_url);

        // A forged token for another order is ignored.
        $this->payments()->confirmReturn($payment, ['token' => 'OTHER']);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $this->payments()->confirmReturn($payment->fresh(), ['token' => 'PP1']);
        $payment->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame('CAP1', $payment->gateway_payment_id);
        $this->assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/capture') && $r->hasHeader('PayPal-Request-Id', 'capture-'.$payment->uuid));
    }

    public function test_paypal_webhook_must_pass_paypal_verification(): void
    {
        $this->enablePayPal();
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21', 'expires_in' => 32400]),
            'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE']),
        ]);
        $headers = ['HTTP_PAYPAL_AUTH_ALGO' => 'SHA256withRSA', 'HTTP_PAYPAL_CERT_URL' => 'https://api.paypal.com/cert', 'HTTP_PAYPAL_TRANSMISSION_ID' => 't1', 'HTTP_PAYPAL_TRANSMISSION_SIG' => 'sig', 'HTTP_PAYPAL_TRANSMISSION_TIME' => now()->toIso8601String(), 'CONTENT_TYPE' => 'application/json'];
        $body = json_encode(['id' => 'WH-1', 'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => []]);

        $this->call('POST', '/webhooks/payments/paypal', [], [], [], $headers, $body)->assertStatus(400);
        $this->call('POST', '/webhooks/payments/paypal', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->post('/webhooks/payments/bank_transfer')->assertNotFound();
    }

    // ---------------------------------------------------------------- Bank transfer

    public function test_bank_transfer_waits_for_an_admin_to_verify_the_exact_amount(): void
    {
        $this->enableBank();
        $order = Order::factory()->create(['total_cents' => 6600]);
        $admin = $this->admin(Role::MANAGER);

        $payment = $this->payments()->start($order, PaymentGateway::BankTransfer);
        $this->assertSame(PaymentStatus::AwaitingTransfer, $payment->status);
        $this->assertSame(OrderPaymentStatus::AwaitingTransfer, $order->fresh()->payment_status);
        $this->assertSame('Burok Translation LLC', $payment->instructions['account_name']);
        $this->assertStringStartsWith($order->number.'-', $payment->instructions['reference']);

        try {
            $this->payments()->verifyBankTransfer($payment, 6500, 'BANK-1', null, $admin);
            $this->fail('a short transfer must not be accepted');
        } catch (PaymentException) {
            $this->assertSame(PaymentStatus::AwaitingTransfer, $payment->fresh()->status);
        }

        $this->payments()->verifyBankTransfer($payment->fresh(), 6600, 'BANK-1', 'Seen on statement', $admin);
        $payment->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertTrue($payment->verifiedBy->is($admin));
        $this->assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertDatabaseHas('activity_logs', ['event' => 'payment.transfer_verified']);
    }

    // ---------------------------------------------------------------- Refunds

    public function test_partial_then_full_stripe_refund_and_no_over_refund(): void
    {
        [$order, $payment] = $this->succeededStripePayment(5000);
        $admin = $this->admin(Role::MANAGER);
        Http::fake(['api.stripe.com/v1/refunds' => Http::sequence()->push(['id' => 're_1', 'status' => 'succeeded'])->push(['id' => 're_2', 'status' => 'succeeded'])]);

        $first = $this->payments()->refundNow($payment, 2000, 'Late delivery', $admin);
        $this->assertSame(RefundStatus::Succeeded, $first->status);
        $this->assertSame(OrderPaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
        $this->assertSame(3000, $this->payments()->refundableCents($payment->fresh()));
        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://api.stripe.com/v1/refunds' && $r['amount'] === 2000 && $r['payment_intent'] === 'pi_123' && $r->hasHeader('Idempotency-Key', $first->uuid));

        try {
            $this->payments()->refundNow($payment->fresh(), 3001, 'Too much', $admin);
            $this->fail('more than was paid must be refused');
        } catch (PaymentException) {
            // expected
        }

        $this->payments()->refundNow($payment->fresh(), 3000, 'Rest', $admin);
        $this->assertSame(OrderPaymentStatus::Refunded, $order->fresh()->payment_status);
        $this->assertSame(5000, $payment->fresh()->refunded_cents);
    }

    public function test_a_refund_that_never_reached_stripe_can_be_retried_with_the_same_key(): void
    {
        [, $payment] = $this->succeededStripePayment(5000);
        $admin = $this->admin(Role::MANAGER);
        Http::fake(['api.stripe.com/v1/refunds' => Http::sequence()->pushFailedConnection()->push(['id' => 're_1', 'status' => 'succeeded'])]);

        try {
            $this->payments()->refundNow($payment, 5000, 'Cancelled', $admin);
            $this->fail('the network error is reported');
        } catch (PaymentException) {
            // expected
        }

        $refund = $payment->refunds()->sole();
        $this->assertSame(RefundStatus::Processing, $refund->status);
        $this->assertSame(0, $this->payments()->refundableCents($payment->fresh()), 'the pending refund holds the amount');

        $this->payments()->retryRefund($refund, $admin);
        $this->assertSame(RefundStatus::Succeeded, $refund->fresh()->status);
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('Idempotency-Key', $refund->uuid));
    }

    public function test_refund_request_queue_approve_partially_or_reject(): void
    {
        [$order, $payment] = $this->succeededStripePayment(5000);
        $customer = User::factory()->create();
        $admin = $this->admin(Role::MANAGER);
        Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_1', 'status' => 'pending'])]);

        $request = $this->payments()->requestRefund($payment, 5000, 'Wrong language', $customer);
        $this->assertSame(RefundStatus::Requested, $request->status);

        $approved = $this->payments()->approveRefund($request, $admin, 1500, 'Half the pages were fine');
        $this->assertSame(RefundStatus::Processing, $approved->status, 'Stripe confirms later');
        $this->assertSame(1500, $approved->amount_cents);

        // Stripe confirms by webhook.
        $this->stripeWebhook(['id' => 'evt_r1', 'type' => 'refund.updated', 'livemode' => false, 'data' => ['object' => ['id' => 're_1', 'object' => 'refund', 'status' => 'succeeded']]])->assertOk();
        $this->assertSame(RefundStatus::Succeeded, $approved->fresh()->status);
        $this->assertSame(OrderPaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);

        $second = $this->payments()->requestRefund($payment->fresh(), 1000, 'Again', $customer);
        $rejected = $this->payments()->rejectRefund($second, $admin, 'Already compensated');
        $this->assertSame(RefundStatus::Rejected, $rejected->status);
        $this->assertSame(3500, $this->payments()->refundableCents($payment->fresh()));

        $this->expectException(PaymentException::class);
        $this->payments()->approveRefund($rejected, $admin);
    }

    public function test_bank_transfer_refunds_need_the_reference_of_the_transfer_sent(): void
    {
        $this->enableBank();
        $order = Order::factory()->create(['total_cents' => 3000]);
        $admin = $this->admin(Role::MANAGER);
        $payment = $this->payments()->start($order, PaymentGateway::BankTransfer);
        $payment = $this->payments()->verifyBankTransfer($payment, 3000, 'IN-1', null, $admin);

        try {
            $this->payments()->refundNow($payment, 3000, 'Cancelled', $admin);
            $this->fail('a manual refund needs a reference');
        } catch (PaymentException) {
            $this->assertSame(0, $payment->refunds()->count());
        }

        $refund = $this->payments()->refundNow($payment->fresh(), 3000, 'Cancelled', $admin, 'OUT-77');
        $this->assertSame(RefundStatus::Succeeded, $refund->status);
        $this->assertSame('OUT-77', $refund->gateway_reference);
        $this->assertSame(OrderPaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    // ---------------------------------------------------------------- helpers

    private function payments(): PaymentService
    {
        return app(PaymentService::class);
    }

    private function enableStripe(): void
    {
        app(SettingService::class)->update('payments', ['stripe_enabled' => true, 'stripe_mode' => 'sandbox', 'stripe_sandbox_secret_key' => self::STRIPE_SECRET, 'stripe_sandbox_webhook_secret' => self::STRIPE_WHSEC], null);
    }

    private function enablePayPal(): void
    {
        app(SettingService::class)->update('payments', ['paypal_enabled' => true, 'paypal_mode' => 'sandbox', 'paypal_sandbox_client_id' => 'client-1', 'paypal_sandbox_client_secret' => 'secret-1', 'paypal_sandbox_webhook_id' => 'WH123'], null);
    }

    private function enableBank(): void
    {
        app(SettingService::class)->update('payments', ['bank_enabled' => true, 'bank_account_name' => 'Burok Translation LLC', 'bank_name' => 'First Bank', 'bank_account_number' => '000123456789'], null);
    }

    /** @return array{0: Order, 1: Payment} */
    private function stripePayment(int $cents): array
    {
        $this->enableStripe();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_'.$cents, 'url' => 'https://checkout.stripe.com/c/pay/x'])]);
        $order = Order::factory()->create(['subtotal_cents' => $cents, 'total_cents' => $cents]);

        return [$order, $this->payments()->start($order, PaymentGateway::Stripe)];
    }

    /** @return array{0: Order, 1: Payment} */
    private function succeededStripePayment(int $cents): array
    {
        [$order, $payment] = $this->stripePayment($cents);
        $this->stripeWebhook($this->sessionEvent('evt_paid_'.$cents, $payment->gateway_reference, $cents))->assertOk();

        return [$order->fresh(), $payment->fresh()];
    }

    private function paidOrder(): Order
    {
        $order = Order::factory()->create();
        $order->forceFill(['payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => $order->total_cents, 'paid_at' => now()])->save();

        return $order;
    }

    /** @return array<string, mixed> */
    private function sessionEvent(string $id, string $session, int $cents): array
    {
        return ['id' => $id, 'type' => 'checkout.session.completed', 'livemode' => false, 'data' => ['object' => [
            'id' => $session, 'object' => 'checkout.session', 'payment_status' => 'paid', 'status' => 'complete',
            'amount_total' => $cents, 'currency' => 'usd', 'payment_intent' => 'pi_123',
        ]]];
    }

    /** @param array<string, mixed> $event */
    private function stripeWebhook(array $event, ?string $signature = null, ?int $timestamp = null, string $secret = self::STRIPE_WHSEC): \Illuminate\Testing\TestResponse
    {
        $payload = json_encode($event, JSON_THROW_ON_ERROR);
        $timestamp ??= time();
        $signature ??= 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return $this->call('POST', '/webhooks/payments/stripe', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload);
    }
}
