<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\ApproveRefundRequest;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Finance\RejectRefundRequest;
use App\Models\Refund;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentListService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(FinanceIndexRequest $request, PaymentListService $lists): View
    {
        Gate::authorize('viewAny', Refund::class);

        return view('admin.refunds.index', [
            'refunds' => $lists->refunds($request->filters()),
            'counts' => $lists->refundCounts(),
            'filters' => $request->filters(),
            'statuses' => RefundStatus::cases(),
        ]);
    }

    public function show(Refund $refund): View
    {
        Gate::authorize('view', $refund);
        $refund->load(['order', 'payment', 'requestedByUser:id,first_name,last_name,email', 'requestedByAdmin:id,name', 'decidedBy:id,name']);

        return view('admin.refunds.show', [
            'refund' => $refund,
            'refundable' => $this->payments->refundableCents($refund->payment) + ($refund->status === RefundStatus::Requested ? $refund->amount_cents : 0),
        ]);
    }

    public function approve(ApproveRefundRequest $request, Refund $refund): RedirectResponse
    {
        return $this->act(fn (): Refund => $this->payments->approveRefund($refund, $request->user('admin'), $request->amountCents(), $request->validated('note'), $request->validated('transfer_reference')), $refund);
    }

    public function reject(RejectRefundRequest $request, Refund $refund): RedirectResponse
    {
        return $this->act(fn (): Refund => $this->payments->rejectRefund($refund, $request->user('admin'), $request->validated('note')), $refund);
    }

    public function retry(Request $request, Refund $refund): RedirectResponse
    {
        Gate::authorize('retry', $refund);

        return $this->act(fn (): Refund => $this->payments->retryRefund($refund, $request->user('admin'), $request->input('transfer_reference')), $refund);
    }

    /** @param callable(): Refund $action */
    private function act(callable $action, Refund $refund): RedirectResponse
    {
        try {
            $refund = $action();
        } catch (PaymentException $e) {
            return back()->withInput()->withErrors(['refund' => $e->getMessage()]);
        }

        return to_route('admin.refunds.show', $refund)->with('status', match ($refund->status) {
            RefundStatus::Succeeded => 'Refund sent.',
            RefundStatus::Processing => 'Refund sent. The payment provider will confirm it shortly.',
            RefundStatus::Rejected => 'Refund rejected.',
            RefundStatus::Failed => 'The refund failed: '.$refund->failure_reason,
            default => 'Saved.',
        });
    }
}
