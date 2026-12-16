<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Enums\PaymentGateway;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pay an order or a monthly invoice from Billing with one of the active gateways. */
class PayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        $available = array_map(fn (PaymentGateway $g): string => $g->value, app(PaymentGatewayManager::class)->available());

        return ['payment' => ['required', Rule::in($available)]];
    }

    public function messages(): array
    {
        return ['payment.required' => 'Choose how you want to pay.', 'payment.in' => 'This payment method is not available right now. Choose another.'];
    }

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::from((string) $this->validated('payment'));
    }
}
