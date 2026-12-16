<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PayRequest;
use App\Models\Invoice;
use App\Services\Account\BillingService;
use App\Services\Invoices\InvoiceService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Payments and invoices: what is due, the history, PDF invoices and refunds. */
class BillingController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function index(Request $request, PaymentGatewayManager $gateways): View
    {
        $user = $request->user('web');

        return view('account.billing', [
            'pendingOrders' => $this->billing->pendingOrders($user),
            'openQuotes' => $this->billing->openQuotes($user),
            'openInvoices' => $this->billing->openInvoices($user),
            'invoices' => $this->billing->invoices($user),
            'payments' => $this->billing->payments($user),
            'refunds' => $this->billing->refunds($user),
            'gateways' => $gateways->available(),
        ]);
    }

    public function pdf(Request $request, Invoice $invoice, InvoiceService $invoices): Response
    {
        abort_unless($invoice->isVisibleTo($request->user('web')), 404);

        return $invoices->pdf($invoice);
    }

    public function payInvoice(PayRequest $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isVisibleTo($request->user('web')), 404);

        try {
            $payment = $this->billing->payInvoice($invoice, $request->gateway());
        } catch (PaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage() === 'This invoice has nothing left to pay.' ? $e->getMessage() : "We couldn't start the payment. Nothing was charged. Please try again or choose another payment method."]);
        }

        if ($payment->status !== PaymentStatus::AwaitingTransfer && $payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return to_route('account.billing')->with('bank', array_filter((array) $payment->instructions));
    }
}
