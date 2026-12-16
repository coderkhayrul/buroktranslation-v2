<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use App\Enums\PaymentGateway;
use App\Models\Quote;
use App\Services\Orders\QuoteService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The customer accepts a quote (from its private link or their account) and chooses how to pay. */
class AcceptQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the private link is the permission; the controller resolves it
    }

    public function rules(): array
    {
        $available = array_map(fn (PaymentGateway $g): string => $g->value, app(PaymentGatewayManager::class)->available());
        $quote = $this->quote();
        $shipping = $quote instanceof Quote && $quote->shipping_method !== null && $quote->order === null;

        return [
            'payment' => ['required', Rule::in($available)],
            'terms' => ['accepted'],
            'address_line' => [$shipping ? 'required' : 'nullable', 'string', 'max:255'],
            'city' => [$shipping ? 'required' : 'nullable', 'string', 'max:120'],
            'postal_code' => [$shipping ? 'required' : 'nullable', 'string', 'max:20'],
            'country' => [$shipping ? 'required' : 'nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment.required' => 'Choose how you want to pay.',
            'payment.in' => 'This payment method is not available right now. Choose another.',
            'terms.accepted' => 'Please accept the terms to continue.',
            'address_line.required' => 'Enter the street address.',
            'city.required' => 'Enter the city.',
            'postal_code.required' => 'Enter the postal code.',
            'country.required' => 'Enter the country.',
        ];
    }

    /** The quote: from its private link, or (in the customer's account) from its reference. */
    public function quote(): ?Quote
    {
        $bound = $this->route('quote');

        return $bound instanceof Quote ? $bound : app(QuoteService::class)->findByToken((string) $this->route('token'));
    }

    public function gateway(): PaymentGateway
    {
        return PaymentGateway::from($this->validated('payment'));
    }

    /** @return array{address_line?: string, city?: string, postal_code?: string, country?: string} */
    public function address(): array
    {
        return array_filter($this->safe()->only(['address_line', 'city', 'postal_code', 'country']));
    }
}
