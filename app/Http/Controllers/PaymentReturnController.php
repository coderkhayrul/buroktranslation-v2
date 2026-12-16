<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\PaymentException;
use App\Services\Orders\OrderTrackingService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where Stripe and PayPal send the customer back. The page itself proves nothing:
 * the payment is checked with the gateway (and by webhook) before anything is marked paid.
 */
class PaymentReturnController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly OrderTrackingService $tracking,
    ) {}

    public function return(Request $request, Payment $payment): RedirectResponse
    {
        try {
            $payment = $this->payments->confirmReturn($payment, $request->only(['token', 'session_id', 'PayerID']));
        } catch (PaymentException $e) {
            return $this->toOrder($request, $payment)->with('payment_error', $e->getMessage());
        }

        return $this->toOrder($request, $payment)->with(...match ($payment->status) {
            PaymentStatus::Succeeded => ['status', $payment->order !== null ? "Thank you! Payment for order {$payment->order->number} was received." : "Thank you! Payment for invoice {$payment->reference()} was received."],
            PaymentStatus::Failed => ['payment_error', $payment->failure_reason ?? 'The payment did not go through.'],
            default => ['status', 'We are confirming your payment. You will get an email as soon as it is complete.'],
        });
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        $this->payments->cancelCheckout($payment);

        return $this->toOrder($request, $payment)->with('payment_error', $payment->order !== null
            ? 'The payment was cancelled. Your order is saved: you can pay from this page.'
            : 'The payment was cancelled. The invoice is still open: you can pay it from this page.');
    }

    /**
     * Back to the order on the tracking page, which this browser may open without the email (it just paid for it).
     * An invoice payment goes back to Billing in the customer's account.
     */
    private function toOrder(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->order === null) {
            return to_route('account.billing');
        }

        $order = $payment->order;
        $this->tracking->remember($request->session(), $order);

        return to_route('track', ['order' => $order->number]);
    }
}
