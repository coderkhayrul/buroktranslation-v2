<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Finance\RefundPaymentRequest;
use App\Http\Requests\Admin\Finance\VerifyBankTransferRequest;
use App\Models\Payment;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentListService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(FinanceIndexRequest $request, PaymentListService $lists): View
    {
        Gate::authorize('viewAny', Payment::class);

        return view('admin.payments.index', [
            'payments' => $lists->payments($request->filters()),
            'counts' => $lists->paymentCounts(),
            'filters' => $request->filters(),
            'statuses' => PaymentStatus::cases(),
            'gateways' => PaymentGateway::cases(),
        ]);
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);
        $payment->load(['order.user', 'order.invoice', 'invoice.businessAccount', 'invoice.orders:id,number,invoice_id,total_cents,payment_status', 'verifiedBy:id,name', 'refunds' => fn ($q) => $q->latest()->with('decidedBy:id,name', 'requestedByAdmin:id,name', 'requestedByUser:id,first_name,last_name')]);

        return view('admin.payments.show', [
            'payment' => $payment,
            'refundable' => $this->payments->refundableCents($payment),
        ]);
    }

    public function verify(VerifyBankTransferRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $this->payments->verifyBankTransfer($payment, $request->amountCents(), $request->validated('bank_reference'), $request->validated('note'), $request->user('admin'));
        } catch (PaymentException $e) {
            return back()->withInput()->withErrors(['amount_received' => $e->getMessage()]);
        }

        return to_route('admin.payments.show', $payment)->with('status', 'Transfer verified. The order is marked as paid.');
    }

    public function refund(RefundPaymentRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $refund = $this->payments->refundNow($payment, $request->amountCents(), $request->validated('reason'), $request->user('admin'), $request->validated('transfer_reference'));
        } catch (PaymentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return to_route('admin.payments.show', $payment)->with('status', match ($refund->status->value) {
            'succeeded' => 'Refund sent.',
            'processing' => 'Refund sent. The payment provider will confirm it shortly.',
            default => 'The refund failed: '.$refund->failure_reason,
        });
    }
}
