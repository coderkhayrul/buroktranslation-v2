<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\PlaceOrderRequest;
use App\Models\Language;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\Orders\OrderMailFormat;
use App\Services\Orders\OrderService;
use App\Services\Orders\OrderTrackingService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Pricing\Money;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** The public order form (order.html): priced and paid on the server. */
class OrderController extends Controller
{
    public function show(SettingService $settings, PaymentGatewayManager $gateways): View
    {
        $rates = $settings->group('pricing');

        return view('pages.order', [
            'languages' => Language::query()->active()->orderBy('name_en')->get(['id', 'name_en', 'code']),
            'gateways' => $gateways->available(),
            'rates' => $rates,
            'shipping' => collect(ShippingMethod::cases())->mapWithKeys(fn (ShippingMethod $m): array => [$m->value => Money::toCents((string) $rates[$m->settingKey()])])->all(),
            'supportPhone' => (string) $settings->get('general.support_phone'),
        ]);
    }

    public function store(PlaceOrderRequest $request, OrderService $orders, OrderTrackingService $tracking): JsonResponse
    {
        $order = $orders->place($request->safe()->except(['files', 'pages', 'terms']), $request->documents(), $request->gateway(), $request->user('web'));

        try {
            $payment = $orders->startPayment($order, $request->gateway());
        } catch (PaymentException) {
            $message = "We couldn't start the payment. Nothing was charged. Please try again or choose another payment method.";

            return response()->json(['message' => $message, 'errors' => ['payment' => [$message]]], 422);
        }

        $tracking->remember($request->session(), $order); // the tracking page opens it without asking for the email

        return response()->json($this->placed($order, $payment), 201);
    }

    /** @return array<string, mixed> what the page shows next (redirect to the gateway, or the confirmation) */
    private function placed(Order $order, Payment $payment): array
    {
        $hours = (int) ($order->details['turnaround_hours'] ?? 24);

        return [
            'number' => $order->number,
            'email' => $order->customer_email,
            'total' => Money::display($order->total_cents),
            'eta' => OrderMailFormat::date(now()->addHours($hours)->startOfHour()),
            'track_url' => route('track', ['order' => $order->number]),
            'redirect_url' => $payment->status === PaymentStatus::AwaitingTransfer ? null : $payment->checkout_url,
            'bank' => $payment->gateway === PaymentGateway::BankTransfer ? array_filter((array) $payment->instructions) : null,
        ];
    }
}
