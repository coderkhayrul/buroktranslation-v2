<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Enums\GatewayMode;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Payment gateways. Keys are checked against their mode (test keys in sandbox, live keys in live),
 * and a gateway can only be switched on when its current mode has every credential it needs.
 */
class UpdatePaymentSettingsRequest extends SettingsRequest
{
    public function group(): string
    {
        return 'payments';
    }

    public function rules(): array
    {
        $rules = [
            ...$this->booleanRules(),
            'stripe_mode' => ['required', Rule::enum(GatewayMode::class)],
            'paypal_mode' => ['required', Rule::enum(GatewayMode::class)],
            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9 \-]+$/'],
            'bank_routing_number' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]+$/'],
            'bank_swift' => ['nullable', 'string', 'regex:/^[A-Za-z]{6}[A-Za-z0-9]{2}([A-Za-z0-9]{3})?$/'],
            'bank_iban' => ['nullable', 'string', 'max:42', 'regex:/^[A-Za-z]{2}[0-9]{2}[A-Za-z0-9 ]{8,38}$/'],
            'bank_instructions' => ['nullable', 'string', 'max:500'],
            'bank_payment_days' => ['required', 'integer', 'between:1,60'],
        ];

        foreach (GatewayMode::cases() as $mode) {
            $env = $mode === GatewayMode::Live ? 'live' : 'test';
            $m = $mode->value;

            $rules["stripe_{$m}_publishable_key"] = ['nullable', 'string', 'max:255', "regex:/^pk_{$env}_[A-Za-z0-9]+$/"];
            $rules["stripe_{$m}_secret_key"] = ['nullable', 'string', 'max:255', "regex:/^(sk|rk)_{$env}_[A-Za-z0-9]+$/"];
            $rules["stripe_{$m}_webhook_secret"] = ['nullable', 'string', 'max:255', 'regex:/^whsec_[A-Za-z0-9]+$/'];
            $rules["paypal_{$m}_client_id"] = ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-]+$/'];
            $rules["paypal_{$m}_client_secret"] = ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-]+$/'];
            $rules["paypal_{$m}_webhook_id"] = ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+$/'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [
            'bank_swift.regex' => 'Enter an 8 or 11 character SWIFT/BIC code.',
            'bank_iban.regex' => 'Enter a valid IBAN, starting with the country code.',
        ];

        foreach (GatewayMode::cases() as $mode) {
            $env = $mode === GatewayMode::Live ? 'live' : 'test';
            $messages["stripe_{$mode->value}_publishable_key.regex"] = "Use a {$env} publishable key (pk_{$env}_…).";
            $messages["stripe_{$mode->value}_secret_key.regex"] = "Use a {$env} secret key (sk_{$env}_… or rk_{$env}_…).";
            $messages["stripe_{$mode->value}_webhook_secret.regex"] = 'Use the signing secret from the Stripe webhook (whsec_…).';
        }

        return $messages;
    }

    public function attributes(): array
    {
        $names = [];

        foreach (GatewayMode::cases() as $mode) {
            $label = $mode === GatewayMode::Live ? 'live' : 'sandbox';
            $names["stripe_{$mode->value}_secret_key"] = "Stripe $label secret key";
            $names["stripe_{$mode->value}_webhook_secret"] = "Stripe $label webhook signing secret";
            $names["paypal_{$mode->value}_client_id"] = "PayPal $label client ID";
            $names["paypal_{$mode->value}_client_secret"] = "PayPal $label secret";
            $names["paypal_{$mode->value}_webhook_id"] = "PayPal $label webhook ID";
        }

        return $names + [
            'bank_account_name' => 'account name',
            'bank_name' => 'bank name',
            'bank_account_number' => 'account number',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->boolean('stripe_enabled')) {
                    $mode = $this->input('stripe_mode');
                    $this->requireSecrets($validator, ["stripe_{$mode}_secret_key", "stripe_{$mode}_webhook_secret"]);
                }

                if ($this->boolean('paypal_enabled')) {
                    $mode = $this->input('paypal_mode');
                    $this->requireValues($validator, ["paypal_{$mode}_client_id", "paypal_{$mode}_webhook_id"]);
                    $this->requireSecrets($validator, ["paypal_{$mode}_client_secret"]);
                }

                if ($this->boolean('bank_enabled')) {
                    $this->requireValues($validator, ['bank_account_name', 'bank_name', 'bank_account_number']);
                }
            },
        ];
    }

    /** @param list<string> $keys plain (non-secret) fields that must be filled */
    private function requireValues(Validator $validator, array $keys): void
    {
        foreach ($keys as $key) {
            if (blank($this->input($key))) {
                $validator->errors()->add($key, __('Enter the :field.', ['field' => $this->attributes()[$key] ?? str_replace('_', ' ', $key)]));
            }
        }
    }

}
