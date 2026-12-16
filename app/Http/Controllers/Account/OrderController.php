<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AccountOrderIndexRequest;
use App\Http\Requests\Account\PayRequest;
use App\Http\Requests\Account\RequestRevisionRequest;
use App\Http\Requests\Account\StoreReviewRequest;
use App\Models\Order;
use App\Models\OrderFile;
use App\Services\Account\AccountOrderService;
use App\Services\Account\BillingService;
use App\Services\Orders\OrderFileService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** My orders: the list, one order, its files, changes, a review and "Delete my files". */
class OrderController extends Controller
{
    public function __construct(private readonly AccountOrderService $orders) {}

    public function index(AccountOrderIndexRequest $request): View
    {
        $user = $request->user('web');

        return view('account.orders.index', [
            'orders' => $this->orders->paginate($user, $request->tab()),
            'counts' => $this->orders->counts($user),
            'tab' => $request->tab(),
        ]);
    }

    public function show(Request $request, Order $order, ReviewService $reviews, PaymentGatewayManager $gateways): View
    {
        $user = $this->authorizeOrder($request, $order);

        return view('account.orders.show', [
            'order' => $this->orders->load($order),
            'canReview' => $reviews->canReview($order, $user),
            'canDeleteFiles' => $this->orders->canDeleteFiles($order),
            'gateways' => $gateways->available(),
            'linguist' => $order->assignments->first()?->linguist,
        ]);
    }

    public function download(Request $request, Order $order, OrderFile $file, OrderFileService $files): StreamedResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($this->orders->canDownload($order, $file), 404);

        return $files->download($file);
    }

    public function revision(RequestRevisionRequest $request, Order $order): RedirectResponse
    {
        $user = $this->authorizeOrder($request, $order);
        $this->orders->requestRevision($order, $user, (string) $request->validated('body'));

        return back()->with('status', "Thanks. We'll check your request and send the order back to your linguist. We'll email you when it's updated.");
    }

    public function review(StoreReviewRequest $request, Order $order, ReviewService $reviews): RedirectResponse
    {
        $user = $this->authorizeOrder($request, $order);
        $reviews->submit($order, $user, $request->validated());

        return back()->with('status', 'Thank you for your review. It will appear on our website once our team has checked it.');
    }

    public function deleteFiles(Request $request, Order $order): RedirectResponse
    {
        $user = $this->authorizeOrder($request, $order);
        $count = $this->orders->deleteFiles($order, $user);

        return back()->with('status', $count === 1 ? '1 file was deleted for good.' : "{$count} files were deleted for good.");
    }

    public function pay(PayRequest $request, Order $order, BillingService $billing): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        try {
            $payment = $billing->payOrder($order, $request->gateway());
        } catch (PaymentException) {
            return back()->withErrors(['payment' => "We couldn't start the payment. Nothing was charged. Please try again or choose another payment method."]);
        }

        if ($payment->status !== PaymentStatus::AwaitingTransfer && $payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return to_route('account.orders.show', $order)->with('bank', array_filter((array) $payment->instructions));
    }

    /** Only the customer's own orders, or their company's when they manage its team (404 otherwise: no hint that it exists). */
    private function authorizeOrder(Request $request, Order $order): \App\Models\User
    {
        $user = $request->user('web');
        abort_unless($order->isVisibleTo($user), 404);

        return $user;
    }
}
