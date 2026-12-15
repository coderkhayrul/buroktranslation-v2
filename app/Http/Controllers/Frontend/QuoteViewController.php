<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AcceptQuoteRequest;
use App\Models\Quote;
use App\Services\Orders\OrderTrackingService;
use App\Services\Orders\QuoteService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The customer's private quote link: review, accept and pay. */
class QuoteViewController extends Controller
{
    public function __construct(private readonly QuoteService $quotes) {}

    public function show(string $token, PaymentGatewayManager $gateways): View
    {
        $quote = $this->resolve($token);

        return view('pages.quote', [
            'quote' => $quote,
            'token' => $token,
            'gateways' => $gateways->available(),
        ]);
    }

    public function accept(AcceptQuoteRequest $form, string $token, OrderTrackingService $tracking): RedirectResponse
    {
        $quote = $this->resolve($token);

        $order = $this->quotes->convert($quote, ['recipient_name' => $quote->customer_name, ...$form->address()]);
        $tracking->remember($form->session(), $order);

        try {
            $payment = $this->quotes->pay($order, $form->gateway());
        } catch (PaymentException) {
            return back()->withErrors(['payment' => "We couldn't start the payment. Nothing was charged. Please try again or choose another payment method."]);
        }

        if ($payment->status !== PaymentStatus::AwaitingTransfer && $payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return to_route('quotes.view', $token)->with('bank', array_filter((array) $payment->instructions));
    }

    private function resolve(string $token): Quote
    {
        $quote = $this->quotes->findByToken($token);
        abort_if($quote === null, 404);

        return $quote;
    }
}
