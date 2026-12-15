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
            PaymentStatus::Succeeded => ['status', "Thank you! Payment for order {$payment->order->number} was received."],
            PaymentStatus::Failed => ['payment_error', $payment->failure_reason ?? 'The payment did not go through.'],
            default => ['status', 'We are confirming your payment. You will get an email as soon as it is complete.'],
        });
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        $this->payments->cancelCheckout($payment);

        return $this->toOrder($request, $payment)->with('payment_error', 'The payment was cancelled. Your order is saved: you can pay from this page.');
    }

    /** Back to the order on the tracking page, which this browser may open without the email (it just paid for it). */
    private function toOrder(Request $request, Payment $payment): RedirectResponse
    {
        $order = $payment->order;
        $this->tracking->remember($request->session(), $order);

        return to_route('track', ['order' => $order->number]);
    }
}
