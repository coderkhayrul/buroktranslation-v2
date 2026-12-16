<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\ActivityCategory;
use App\Enums\InvoiceStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Admin;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Invoices\InvoiceService;
use App\Services\Orders\OrderStatusService;
use App\Services\Pricing\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Every change to payments and refunds goes through here.
 *
 * - Amounts come from the order, never from the customer, and what the gateway reports
 *   is compared with what was expected before an order is marked paid.
 * - One idempotency key = one payment: retries and double clicks return the same payment,
 *   and the same key is sent to the gateway so it never creates a second charge.
 * - Webhooks are signature-checked by the driver and applied once per event id.
 * - Refunds can never add up to more than was paid.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly InvoiceService $invoices,
        private readonly ActivityLogService $activity,
        private readonly OrderStatusService $orderStatus,
    ) {}

    /**
     * Start paying an order, or return the payment already started with this key.
     *
     * @param  ?string  $idempotencyKey  sent by the checkout page for each "Pay" click; derived when absent
     *
     * @throws PaymentException
     */
    public function start(Order $order, PaymentGateway $gateway, ?string $idempotencyKey = null): Payment
    {
        if (! $this->gateways->isAvailable($gateway)) {
            throw new PaymentException('This payment method is not available right now.');
        }

        return $this->begin($this->findOrCreatePayment($order, $gateway, $idempotencyKey));
    }

    /**
     * Pay a business account's open monthly (Net-30) invoice online: one payment for every order on it.
     *
     * @throws PaymentException
     */
    public function startForInvoice(Invoice $invoice, PaymentGateway $gateway, ?string $idempotencyKey = null): Payment
    {
        if (! $this->gateways->isAvailable($gateway)) {
            throw new PaymentException('This payment method is not available right now.');
        }

        return $this->begin($this->findOrCreateInvoicePayment($invoice, $gateway, $idempotencyKey));
    }

    /** Open the gateway's checkout for a new payment (an order's or an invoice's). */
    private function begin(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::Pending || $payment->gateway_reference !== null) {
            return $payment; // already started (or finished): never start it twice
        }

        $gateway = $payment->gateway;
        $driver = $this->gateways->driver($gateway);
        $order = $payment->order;
        $invoice = $payment->invoice;
        $reference = $payment->reference();

        try {
            $checkout = $driver->startCheckout(new CheckoutRequest(
                paymentUuid: $payment->uuid,
                orderNumber: $reference,
                amountCents: $payment->amount_cents,
                currency: $payment->currency,
                description: ($order !== null ? 'Order ' : 'Invoice ').$reference,
                customerEmail: $order?->customer_email ?? (string) ($invoice?->billed_to['email'] ?? ''),
                returnUrl: route('payments.return', $payment),
                cancelUrl: route('payments.cancel', $payment),
                idempotencyKey: $payment->uuid, // the gateway's own duplicate protection
            ));
        } catch (PaymentException $e) {
            $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => mb_substr($e->getMessage(), 0, 255)])->save();

            throw $e;
        }

        $payment->forceFill([
            'status' => $checkout->status,
            'gateway_reference' => $checkout->reference,
            'checkout_url' => $checkout->redirectUrl,
            'instructions' => $checkout->instructions,
        ])->save();

        if ($checkout->status === PaymentStatus::AwaitingTransfer && $order !== null) {
            $order->forceFill(['payment_status' => OrderPaymentStatus::AwaitingTransfer])->save();
        }

        $this->activity->log(ActivityCategory::Payment, 'payment.started', "Payment of {$this->money($payment)} started for {$reference} ({$gateway->label()})", $payment, ['gateway' => $gateway->value]);

        return $payment;
    }

    /** The customer came back from the gateway's page. */
    public function confirmReturn(Payment $payment, array $query): Payment
    {
        if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::NeedsReview], true) || $payment->gateway_reference === null) {
            return $payment;
        }

        $charge = $this->gateways->driver($payment->gateway)->confirm($payment, $query);

        return $charge === null ? $payment : $this->applyCharge($payment, $charge);
    }

    /** The customer left the gateway's page without paying. */
    public function cancelCheckout(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Pending) {
                $payment->forceFill(['status' => PaymentStatus::Cancelled, 'failure_reason' => 'Cancelled at checkout.'])->save();
            }

            return $payment;
        });
    }

    /**
     * Apply a verified webhook once. Returns false when this event was already handled.
     *
     * @throws InvalidWebhookSignature
     */
    public function handleWebhook(PaymentGateway $gateway, Request $request): bool
    {
        $event = $this->gateways->driver($gateway)->parseWebhook($request);

        return DB::transaction(function () use ($gateway, $event): bool {
            try {
                $record = PaymentWebhookEvent::query()->create(['gateway' => $gateway->value, 'event_id' => $event->id, 'type' => mb_substr($event->gatewayType, 0, 100)]);
            } catch (UniqueConstraintViolationException) {
                return false; // a resent event: already applied
            }

            if ($event->reference === null || $event->reference === '' || $event->action === WebhookEvent::IGNORED) {
                return true;
            }

            if (in_array($event->action, [WebhookEvent::REFUND_SUCCEEDED, WebhookEvent::REFUND_FAILED], true)) {
                $this->applyRefundEvent($event);

                return true;
            }

            $payment = Payment::query()->where('gateway', $gateway->value)->where('gateway_reference', $event->reference)->first();

            if ($payment !== null) {
                $record->forceFill(['payment_id' => $payment->id])->save();
                $this->applyCharge($payment, $event->charge ?? GatewayCharge::failed($event->failureReason ?? 'The payment failed.'));
            }

            return true;
        });
    }

    /**
     * Admin confirms a bank transfer arrived. The amount must match the order exactly.
     *
     * @throws PaymentException
     */
    public function verifyBankTransfer(Payment $payment, int $receivedCents, string $bankReference, ?string $note, Admin $by): Payment
    {
        if ($payment->gateway !== PaymentGateway::BankTransfer || $payment->status !== PaymentStatus::AwaitingTransfer) {
            throw new PaymentException('Only bank transfers that are still awaiting payment can be verified.');
        }

        if ($receivedCents !== $payment->amount_cents) {
            throw new PaymentException(sprintf('The amount received (%s) must match the amount due (%s). Contact the customer about the difference.', Money::display($receivedCents), $this->money($payment)));
        }

        $payment->forceFill(['verified_by_admin_id' => $by->id, 'verified_at' => now(), 'verification_note' => $note])->save();
        $payment = $this->applyCharge($payment, new GatewayCharge(true, mb_substr($bankReference, 0, 191), $receivedCents, $payment->currency), $by);

        $this->activity->log(ActivityCategory::Payment, 'payment.transfer_verified', "Verified the bank transfer of {$this->money($payment)} for {$payment->reference()}", $payment, ['bank_reference' => $bankReference], $by);

        return $payment;
    }

    /** Money still available to refund on a payment (paid, minus refunds requested, in progress or done). */
    public function refundableCents(Payment $payment): int
    {
        if ($payment->status !== PaymentStatus::Succeeded) {
            return 0;
        }

        $held = (int) $payment->refunds()
            ->whereIn('status', array_map(fn (RefundStatus $s): string => $s->value, array_filter(RefundStatus::cases(), fn (RefundStatus $s): bool => $s->holdsAmount())))
            ->sum('amount_cents');

        return max(0, $payment->amount_cents - $held);
    }

    /**
     * Queue a refund request (from a customer, or an admin for later approval).
     *
     * @throws PaymentException
     */
    public function requestRefund(Payment $payment, int $amountCents, string $reason, ?User $customer = null, ?Admin $admin = null): Refund
    {
        return DB::transaction(function () use ($payment, $amountCents, $reason, $customer, $admin): Refund {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $this->assertRefundable($payment, $amountCents);

            $refund = Refund::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'amount_cents' => $amountCents,
                'currency' => $payment->currency,
                'status' => RefundStatus::Requested,
                'reason' => $reason,
                'requested_by_user_id' => $customer?->id,
                'requested_by_admin_id' => $admin?->id,
            ]);

            $this->activity->log(ActivityCategory::Payment, 'refund.requested', "Refund of ".Money::display($amountCents)." requested for {$payment->order->number}", $refund, [], $admin ?? $customer);

            return $refund;
        });
    }

    /**
     * Approve a requested refund (optionally for a smaller amount) and send it.
     * For bank transfers, $manualReference is the reference of the transfer the admin sent.
     *
     * @throws PaymentException
     */
    public function approveRefund(Refund $refund, Admin $by, ?int $amountCents = null, ?string $note = null, ?string $manualReference = null): Refund
    {
        $this->assertManualReference($refund->payment, $manualReference);

        $refund = DB::transaction(function () use ($refund, $by, $amountCents, $note): Refund {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($refund->payment_id);

            if ($refund->status !== RefundStatus::Requested) {
                throw new PaymentException('This refund has already been decided.');
            }

            if ($amountCents !== null && $amountCents !== $refund->amount_cents) {
                if ($amountCents < 1 || $amountCents > $refund->amount_cents + $this->refundableCents($payment)) {
                    throw new PaymentException('The refund amount is more than what is left to refund.');
                }

                $refund->amount_cents = $amountCents;
            }

            $refund->forceFill(['status' => RefundStatus::Processing, 'decided_by_admin_id' => $by->id, 'decided_at' => now(), 'decision_note' => $note])->save();
            $this->activity->log(ActivityCategory::Payment, 'refund.approved', "Approved a refund of ".Money::display($refund->amount_cents)." for {$payment->order->number}", $refund, [], $by);

            return $refund;
        });

        return $this->send($refund, $by, $manualReference);
    }

    /**
     * Refund straight away (admin-initiated, full or partial).
     *
     * @throws PaymentException
     */
    public function refundNow(Payment $payment, int $amountCents, string $reason, Admin $by, ?string $manualReference = null): Refund
    {
        $this->assertManualReference($payment, $manualReference);
        $refund = $this->requestRefund($payment, $amountCents, $reason, admin: $by);

        return $this->approveRefund($refund, $by, manualReference: $manualReference);
    }

    /**
     * Send again a refund still marked "processing" (e.g. the gateway could not be reached).
     * The same idempotency key is used, so the gateway never refunds twice.
     *
     * @throws PaymentException
     */
    public function retryRefund(Refund $refund, Admin $by, ?string $manualReference = null): Refund
    {
        if ($refund->status !== RefundStatus::Processing || $refund->gateway_reference !== null) {
            throw new PaymentException('Only refunds that never reached the payment provider can be sent again.');
        }

        return $this->send($refund, $by, $manualReference);
    }

    /** @throws PaymentException */
    public function rejectRefund(Refund $refund, Admin $by, string $note): Refund
    {
        return DB::transaction(function () use ($refund, $by, $note): Refund {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);

            if ($refund->status !== RefundStatus::Requested) {
                throw new PaymentException('This refund has already been decided.');
            }

            $refund->forceFill(['status' => RefundStatus::Rejected, 'decided_by_admin_id' => $by->id, 'decided_at' => now(), 'decision_note' => $note])->save();
            $this->activity->log(ActivityCategory::Payment, 'refund.rejected', "Rejected a refund of ".Money::display($refund->amount_cents)." for {$refund->order->number}", $refund, [], $by);

            return $refund;
        });
    }

    private function findOrCreatePayment(Order $order, PaymentGateway $gateway, ?string $key): Payment
    {
        return DB::transaction(function () use ($order, $gateway, $key): Payment {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id); // one start at a time per order

            if ($order->isPaid()) {
                throw new PaymentException('This order has already been paid.');
            }

            if ($order->payment_status === OrderPaymentStatus::OnAccount) {
                throw new PaymentException('This order is billed on the monthly invoice.');
            }

            if ($order->total_cents < 1) {
                throw new PaymentException('This order has nothing to pay.');
            }

            // Without a key from the page, the same order + method + amount reuses the open payment;
            // after a failed or cancelled attempt, the next one gets a new key.
            $attempt = $order->payments()->where('gateway', $gateway->value)->whereIn('status', [PaymentStatus::Failed->value, PaymentStatus::Cancelled->value])->count();
            $key ??= hash('sha256', implode('|', [$order->id, $gateway->value, $order->total_cents, $order->currency, $attempt]));

            $existing = Payment::query()->where('idempotency_key', $key)->first();

            if ($existing !== null) {
                if ($existing->order_id !== $order->id) {
                    throw new PaymentException('This payment request was already used for another order.');
                }

                return $existing;
            }

            try {
                return Payment::query()->create([
                    'order_id' => $order->id,
                    'gateway' => $gateway,
                    'mode' => $this->gateways->config($gateway)->mode,
                    'status' => PaymentStatus::Pending,
                    'amount_cents' => $order->total_cents,   // from the order, never from the request
                    'currency' => $order->currency,
                    'idempotency_key' => $key,
                ]);
            } catch (UniqueConstraintViolationException) {
                return Payment::query()->where('idempotency_key', $key)->firstOrFail();
            }
        });
    }

    private function findOrCreateInvoicePayment(Invoice $invoice, PaymentGateway $gateway, ?string $key): Payment
    {
        return DB::transaction(function () use ($invoice, $gateway, $key): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id); // one start at a time per invoice
            $due = $this->invoices->outstandingCents($invoice);

            if ($invoice->status !== InvoiceStatus::Open || $due < 1) {
                throw new PaymentException('This invoice has nothing left to pay.');
            }

            $attempt = $invoice->payments()->where('gateway', $gateway->value)->whereIn('status', [PaymentStatus::Failed->value, PaymentStatus::Cancelled->value])->count();
            $key ??= hash('sha256', implode('|', ['invoice', $invoice->id, $gateway->value, $due, $invoice->currency, $attempt]));
            $existing = Payment::query()->where('idempotency_key', $key)->first();

            if ($existing !== null) {
                if ($existing->invoice_id !== $invoice->id) {
                    throw new PaymentException('This payment request was already used for another invoice.');
                }

                return $existing;
            }

            try {
                return Payment::query()->create([
                    'invoice_id' => $invoice->id,
                    'gateway' => $gateway,
                    'mode' => $this->gateways->config($gateway)->mode,
                    'status' => PaymentStatus::Pending,
                    'amount_cents' => $due,                   // from the invoice, never from the request
                    'currency' => $invoice->currency,
                    'idempotency_key' => $key,
                ]);
            } catch (UniqueConstraintViolationException) {
                return Payment::query()->where('idempotency_key', $key)->firstOrFail();
            }
        });
    }

    /**
     * Record what the gateway reported. Safe to call more than once for the same result.
     * A success is recorded even on a payment marked failed or cancelled here: the money was taken.
     */
    private function applyCharge(Payment $payment, GatewayCharge $charge, ?Admin $by = null): Payment
    {
        return DB::transaction(function () use ($payment, $charge, $by): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->invoice_id !== null) {
                return $this->applyInvoiceCharge($payment, $charge, $by);
            }

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::NeedsReview], true)) {
                return $payment; // already recorded: never count money twice
            }

            if (! $charge->succeeded) {
                if (! $payment->status->isOpen()) {
                    return $payment;
                }

                $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => mb_substr($charge->failureReason ?? 'The payment failed.', 0, 255)])->save();

                if ($order->payment_status === OrderPaymentStatus::AwaitingTransfer) {
                    $order->forceFill(['payment_status' => OrderPaymentStatus::Unpaid])->save();
                }

                $this->activity->log(ActivityCategory::Payment, 'payment.failed', "Payment for {$order->number} failed", $payment, ['reason' => $payment->failure_reason]);

                return $payment;
            }

            $problem = match (true) {
                $charge->amountCents !== $payment->amount_cents || strtoupper((string) $charge->currency) !== $payment->currency => sprintf(
                    'The gateway reported %s %s, but %s was due.',
                    $charge->amountCents === null ? 'no amount' : Money::display($charge->amountCents),
                    strtoupper((string) $charge->currency),
                    $this->money($payment),
                ),
                $order->isPaid() => 'The order was already paid by another payment. Refund this one.',
                default => null,
            };

            $payment->forceFill([
                'status' => $problem === null ? PaymentStatus::Succeeded : PaymentStatus::NeedsReview,
                'gateway_payment_id' => $charge->paymentId ?? $payment->gateway_payment_id,
                'failure_reason' => $problem,
                'paid_at' => now(),
            ])->save();

            if ($problem !== null) {
                $this->activity->log(ActivityCategory::Payment, 'payment.needs_review', "Payment for {$order->number} needs review: {$problem}", $payment, [], $by);

                return $payment;
            }

            $order->forceFill([
                'payment_status' => OrderPaymentStatus::Paid,
                'paid_cents' => $order->paid_cents + $payment->amount_cents,
                'paid_at' => now(),
            ])->save();

            if ($order->promo_code_id !== null) {
                PromoCode::query()->whereKey($order->promo_code_id)->increment('redemptions_count'); // counts toward its usage limit
            }

            $this->activity->log(ActivityCategory::Payment, 'payment.succeeded', "Received {$this->money($payment)} for {$order->number} ({$payment->gateway->label()})", $payment, [], $by);
            $this->invoices->paymentReceived($order);
            $this->orderStatus->markPaid($order);

            return $payment;
        });
    }

    /** An invoice payment: on success, every Net-30 order on the invoice is paid and the invoice is settled. */
    private function applyInvoiceCharge(Payment $payment, GatewayCharge $charge, ?Admin $by): Payment
    {
        $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

        if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::NeedsReview], true)) {
            return $payment;
        }

        if (! $charge->succeeded) {
            if ($payment->status->isOpen()) {
                $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => mb_substr($charge->failureReason ?? 'The payment failed.', 0, 255)])->save();
                $this->activity->log(ActivityCategory::Payment, 'payment.failed', "Payment for {$invoice->number} failed", $payment, ['reason' => $payment->failure_reason]);
            }

            return $payment;
        }

        $problem = match (true) {
            $charge->amountCents !== $payment->amount_cents || strtoupper((string) $charge->currency) !== $payment->currency => sprintf(
                'The gateway reported %s %s, but %s was due.',
                $charge->amountCents === null ? 'no amount' : Money::display($charge->amountCents),
                strtoupper((string) $charge->currency),
                $this->money($payment),
            ),
            $invoice->status !== InvoiceStatus::Open => 'The invoice was already paid. Refund this payment.',
            $this->invoices->outstandingCents($invoice) !== $payment->amount_cents => 'The invoice changed after this payment started. Check it and refund the difference.',
            default => null,
        };

        $payment->forceFill([
            'status' => $problem === null ? PaymentStatus::Succeeded : PaymentStatus::NeedsReview,
            'gateway_payment_id' => $charge->paymentId ?? $payment->gateway_payment_id,
            'failure_reason' => $problem,
            'paid_at' => now(),
        ])->save();

        if ($problem !== null) {
            $this->activity->log(ActivityCategory::Payment, 'payment.needs_review', "Payment for {$invoice->number} needs review: {$problem}", $payment, [], $by);

            return $payment;
        }

        $this->invoices->settleOnAccount($invoice);
        $this->activity->log(ActivityCategory::Payment, 'payment.succeeded', "Received {$this->money($payment)} for {$invoice->number} ({$payment->gateway->label()})", $payment, [], $by);

        return $payment;
    }

    /** Send an approved refund to the gateway (or record a manual one). */
    private function send(Refund $refund, Admin $by, ?string $manualReference): Refund
    {
        $payment = $refund->payment;
        $driver = $this->gateways->driver($payment->gateway);

        if ($driver->refundsManually()) {
            $this->assertManualReference($payment, $manualReference);

            return $this->finishRefund($refund, new GatewayRefund(RefundStatus::Succeeded, trim($manualReference)), $by);
        }

        try {
            $result = $driver->refund($payment, $refund->amount_cents, $refund->uuid, $refund->reason);
        } catch (PaymentException $e) {
            $refund->forceFill(['failure_reason' => mb_substr($e->getMessage(), 0, 255)])->save();

            if ($e->getPrevious() !== null) {
                throw $e; // network problem: stays "processing" so it can be sent again with the same key
            }

            return $this->finishRefund($refund, new GatewayRefund(RefundStatus::Failed, null, $e->getMessage()), $by);
        }

        return $this->finishRefund($refund, $result, $by);
    }

    /**
     * Refunds sent by hand (bank transfer) need the reference of the transfer sent. Checked before anything is saved.
     *
     * @throws PaymentException
     */
    private function assertManualReference(Payment $payment, ?string $manualReference): void
    {
        if ($this->gateways->driver($payment->gateway)->refundsManually() && trim((string) $manualReference) === '') {
            throw new PaymentException('Enter the reference of the bank transfer you sent to the customer.');
        }
    }

    private function finishRefund(Refund $refund, GatewayRefund $result, ?Admin $by): Refund
    {
        return DB::transaction(function () use ($refund, $result, $by): Refund {
            $refund = Refund::query()->lockForUpdate()->findOrFail($refund->id);

            if ($refund->status !== RefundStatus::Processing) {
                return $refund;
            }

            $refund->forceFill(['gateway_reference' => $result->reference ?? $refund->gateway_reference]);

            if ($result->status === RefundStatus::Failed) {
                $refund->forceFill(['status' => RefundStatus::Failed, 'failure_reason' => mb_substr($result->failureReason ?? 'The refund failed.', 0, 255)])->save();
                $this->activity->log(ActivityCategory::Payment, 'refund.failed', "Refund for {$refund->order->number} failed", $refund, ['reason' => $refund->failure_reason], $by);

                return $refund;
            }

            if ($result->status === RefundStatus::Processing) {
                $refund->save(); // the gateway confirms later by webhook

                return $refund;
            }

            $payment = Payment::query()->lockForUpdate()->findOrFail($refund->payment_id);
            $order = Order::query()->lockForUpdate()->findOrFail($refund->order_id);

            $refund->forceFill(['status' => RefundStatus::Succeeded, 'processed_at' => now(), 'failure_reason' => null])->save();
            $payment->forceFill(['refunded_cents' => $payment->refunded_cents + $refund->amount_cents])->save();

            $refunded = $order->refunded_cents + $refund->amount_cents;
            $order->forceFill([
                'refunded_cents' => $refunded,
                'payment_status' => $refunded >= $order->paid_cents ? OrderPaymentStatus::Refunded : OrderPaymentStatus::PartiallyRefunded,
            ])->save();

            $this->activity->log(ActivityCategory::Payment, 'refund.succeeded', 'Refunded '.Money::display($refund->amount_cents)." for {$order->number}", $refund, [], $by);

            return $refund;
        });
    }

    private function applyRefundEvent(WebhookEvent $event): void
    {
        $refund = Refund::query()->where('gateway_reference', $event->reference)->first();

        if ($refund !== null) {
            $this->finishRefund($refund, new GatewayRefund(
                $event->action === WebhookEvent::REFUND_SUCCEEDED ? RefundStatus::Succeeded : RefundStatus::Failed,
                $event->reference,
                $event->failureReason,
            ), null);
        }
    }

    /** @throws PaymentException */
    private function assertRefundable(Payment $payment, int $amountCents): void
    {
        if ($payment->status !== PaymentStatus::Succeeded) {
            throw new PaymentException('Only completed payments can be refunded.');
        }

        $left = $this->refundableCents($payment);

        if ($amountCents < 1 || $amountCents > $left) {
            throw new PaymentException('You can refund up to '.Money::display($left).' on this payment.');
        }
    }

    private function money(Payment $payment): string
    {
        return Money::display($payment->amount_cents);
    }
}
