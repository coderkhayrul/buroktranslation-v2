<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Enums\OrderFileKind;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\TrackAddFilesRequest;
use App\Http\Requests\Orders\TrackNotificationsRequest;
use App\Http\Requests\Orders\TrackOrderRequest;
use App\Http\Resources\TrackedOrderResource;
use App\Models\Order;
use App\Models\OrderFile;
use App\Services\Orders\OrderFileService;
use App\Services\Orders\OrderService;
use App\Services\Orders\OrderTrackingService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The public tracking page. Everything after the lookup works only for orders this browser
 * session has looked up (number + email), placed or paid for.
 */
class TrackController extends Controller
{
    public function __construct(
        private readonly OrderTrackingService $tracking,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function show(Request $request, SettingService $settings): View
    {
        // Opened from the confirmation or the payment page: show it straight away.
        $number = mb_strtoupper((string) $request->query('order'));
        $order = preg_match('/^BT-\d{6}$/', $number) === 1 ? Order::query()->where('number', $number)->first() : null;

        return view('pages.track', [
            'initial' => $order !== null && $this->tracking->isRemembered($request->session(), $order) ? $this->resource($order)->resolve($request) : null,
            'supportPhone' => (string) $settings->get('general.support_phone'),
        ]);
    }

    public function lookup(TrackOrderRequest $request): JsonResponse
    {
        $order = $this->tracking->find($request->validated('order'), $request->validated('email'));

        if ($order === null) {
            return response()->json(['message' => "We couldn't find an order with that number and email."], 404);
        }

        $this->tracking->remember($request->session(), $order);

        return $this->resource($order)->response();
    }

    public function addFiles(TrackAddFilesRequest $request, Order $order): JsonResponse
    {
        $this->authorizeSession($request, $order);
        $added = $this->tracking->addFiles($order, $request->file('files'));

        return response()->json([
            'message' => count($added) === 1 ? "1 file added. We'll confirm any price change by email." : count($added)." files added. We'll confirm any price change by email.",
            'order' => $this->resource($order->refresh())->resolve($request),
        ]);
    }

    public function notifications(TrackNotificationsRequest $request, Order $order): JsonResponse
    {
        $this->authorizeSession($request, $order);
        $order = $this->tracking->updatePreferences($order, $request->boolean('email'), $request->boolean('sms'));

        return response()->json([
            'message' => $request->boolean('sms') && ! $order->notify_sms ? 'Saved. Add a phone number to your order (contact us) to get texts.' : 'Update settings saved.',
            'notify_email' => $order->notify_email,
            'notify_sms' => $order->notify_sms,
        ]);
    }

    /** Pay an order whose checkout was cancelled or failed. */
    public function pay(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $this->authorizeSession($request, $order);
        $gateway = $this->payGateway($order);

        if ($gateway === null) {
            return response()->json(['message' => 'Online payment is not available right now. Please contact us.'], 422);
        }

        try {
            $payment = $orders->retryPayment($order, $gateway);
        } catch (PaymentException) {
            return response()->json(['message' => "We couldn't start the payment. Nothing was charged. Please try again."], 422);
        }

        return response()->json([
            'redirect_url' => $payment->status === PaymentStatus::AwaitingTransfer ? null : $payment->checkout_url,
            'bank' => $payment->gateway === PaymentGateway::BankTransfer ? array_filter((array) $payment->instructions) : null,
            'order' => $this->resource($order->refresh())->resolve($request),
        ]);
    }

    public function download(Request $request, Order $order, OrderFile $file, OrderFileService $files): StreamedResponse
    {
        $this->authorizeSession($request, $order);
        abort_unless(
            $file->order_id === $order->id && $file->kind !== OrderFileKind::Source && $file->released_at !== null && $order->status === OrderStatus::Delivered,
            404,
        );

        return $files->download($file);
    }

    private function authorizeSession(Request $request, Order $order): void
    {
        abort_unless($this->tracking->isRemembered($request->session(), $order), 403, 'Look up the order with its number and email first.');
    }

    private function resource(Order $order): TrackedOrderResource
    {
        $order->loadMissing(['source:id,name_en', 'target:id,name_en', 'files', 'shipment']);

        return new TrackedOrderResource($order, $this->tracking->linguistName($order), $this->tracking->canAddFiles($order), $this->payGateway($order)?->value);
    }

    /** The method chosen at checkout if it still works, else the first one available. */
    private function payGateway(Order $order): ?PaymentGateway
    {
        if ($order->status !== OrderStatus::PendingPayment || $order->isPaid()) {
            return null;
        }

        $available = $this->gateways->available();

        return $order->payment_gateway !== null && in_array($order->payment_gateway, $available, true) ? $order->payment_gateway : ($available[0] ?? null);
    }
}
