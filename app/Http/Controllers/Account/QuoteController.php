<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AcceptQuoteRequest;
use App\Models\Quote;
use App\Services\Orders\QuoteService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A quote sent to the signed-in customer's email, opened from Billing instead of the emailed link. */
class QuoteController extends Controller
{
    public function __construct(private readonly QuoteService $quotes) {}

    public function show(Request $request, Quote $quote, PaymentGatewayManager $gateways): View
    {
        $this->authorizeQuote($request, $quote);

        return view('pages.quote', [
            'quote' => $quote->load(['source', 'target', 'order']),
            'token' => null,
            'formAction' => route('account.quotes.accept', $quote),
            'gateways' => $gateways->available(),
        ]);
    }

    public function accept(AcceptQuoteRequest $form, Quote $quote): RedirectResponse
    {
        $user = $this->authorizeQuote($form, $quote);
        $order = $this->quotes->convert($quote, ['recipient_name' => $quote->customer_name, ...$form->address()], null, $user);

        try {
            $payment = $this->quotes->pay($order, $form->gateway());
        } catch (PaymentException) {
            return back()->withErrors(['payment' => "We couldn't start the payment. Nothing was charged. Please try again or choose another payment method."]);
        }

        if ($payment->status !== PaymentStatus::AwaitingTransfer && $payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return to_route('account.orders.show', $order)->with('bank', array_filter((array) $payment->instructions));
    }

    private function authorizeQuote(Request $request, Quote $quote): \App\Models\User
    {
        $user = $request->user('web');
        abort_unless(
            mb_strtolower($quote->customer_email) === mb_strtolower($user->email) && in_array($quote->status, [QuoteStatus::Sent, QuoteStatus::Accepted], true),
            404,
        );

        return $user;
    }
}
