<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\GatewayMode;
use App\Enums\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdatePaymentSettingsRequest;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(PaymentGatewayManager $gateways): View
    {
        return view('admin.settings.payments', [
            ...$this->settings->formData('payments'),
            'modes' => GatewayMode::cases(),
            'available' => $gateways->available(),
            'webhooks' => [
                'stripe' => route('webhooks.payments', PaymentGateway::Stripe->value),
                'paypal' => route('webhooks.payments', PaymentGateway::PayPal->value),
            ],
        ]);
    }

    public function update(UpdatePaymentSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('payments', $request->settings(), $request->user('admin'), $request->clearSecrets());

        return to_route('admin.settings.payments.edit')->with('status', $changed ? 'Payment settings saved.' : 'No changes to save.');
    }
}
