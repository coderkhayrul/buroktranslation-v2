<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ServiceType;
use App\Enums\ShippingMethod;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\QuoteInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Public price check: anyone may ask, so input is kept tight. */
class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('promo_code')) {
            $this->merge(['promo_code' => mb_strtoupper(trim((string) $this->input('promo_code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'service' => ['required', Rule::enum(ServiceType::class)],
            'pages' => ['required_if:service,certified', 'nullable', 'integer', 'between:1,'.PricingService::MAX_PAGES],
            'words' => ['required_if:service,standard', 'nullable', 'integer', 'between:1,'.PricingService::MAX_WORDS],
            'rush' => ['nullable', 'boolean'],
            'notarization' => ['nullable', 'boolean'],
            'apostille' => ['nullable', 'boolean'],
            'printed_copy' => ['nullable', 'boolean'],
            'shipping_method' => ['nullable', Rule::enum(ShippingMethod::class)],
            'promo_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'pages.required_if' => 'Enter the number of pages.',
            'words.required_if' => 'Enter the number of words.',
            'promo_code.regex' => "That code isn't valid. Check the spelling and try again.",
        ];
    }

    public function toInput(): QuoteInput
    {
        return QuoteInput::fromArray([
            ...$this->validated(),
            'rush' => $this->boolean('rush'),
            'notarization' => $this->boolean('notarization'),
            'apostille' => $this->boolean('apostille'),
            'printed_copy' => $this->boolean('printed_copy'),
        ]);
    }
}
