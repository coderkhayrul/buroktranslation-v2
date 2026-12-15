<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Enums\ServiceType;
use App\Enums\ShippingMethod;
use App\Http\Requests\Admin\Linguists\SourceFileRules;
use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Create or edit a custom quote. The price is the sum of its lines. */
class SaveQuoteRequest extends FormRequest
{
    use SourceFileRules;

    private const MONEY = 'regex:/^\d{1,6}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        $quote = $this->route('quote');

        return (bool) ($quote instanceof Quote
            ? $this->user('admin')?->can('manage', $quote)
            : $this->user('admin')?->can('create', Quote::class));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_email' => mb_strtolower(trim((string) $this->input('customer_email'))),
            'lines' => array_values(array_filter((array) $this->input('lines', []), fn ($l): bool => is_array($l) && (filled($l['label'] ?? null) || filled($l['amount'] ?? null)))),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['required', 'email:rfc', 'max:190'],
            'customer_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'source_language_id' => ['required', 'integer', Rule::exists('languages', 'id')],
            'target_language_id' => ['required', 'integer', 'different:source_language_id', Rule::exists('languages', 'id')],
            'quantity' => ['required', 'integer', 'between:1,1000000'],
            'rush' => ['nullable', 'boolean'],
            'notarization' => ['nullable', 'boolean'],
            'apostille' => ['nullable', 'boolean'],
            'shipping_method' => ['nullable', Rule::enum(ShippingMethod::class)],
            'request' => ['nullable', 'string', 'max:3000'],
            'message' => ['nullable', 'string', 'max:3000'],
            'turnaround_hours' => ['required', 'integer', 'between:1,720'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'lines' => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.label' => ['required', 'string', 'max:150'],
            'lines.*.amount' => ['required', self::MONEY],
            ...$this->sourceFileRules('files', false),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $total = array_sum(array_map(fn (array $l): float => (float) ($l['amount'] ?? 0), (array) $this->input('lines', [])));

            if ($total <= 0 && ! $validator->errors()->has('lines.*')) {
                $validator->errors()->add('lines', 'The quote total must be more than $0.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one price line.',
            'lines.*.label.required' => 'Describe each price line.',
            'lines.*.amount.required' => 'Enter an amount for each price line.',
            'lines.*.amount.regex' => 'Enter amounts like 49.50.',
            'target_language_id.different' => 'Choose two different languages.',
            'customer_phone.regex' => 'Enter a valid phone number.',
            'valid_until.after_or_equal' => 'The quote must be valid until today or later.',
            ...$this->sourceFileMessages('files'),
        ];
    }

    /** @return array<string, mixed> */
    public function quoteData(): array
    {
        $data = $this->safe()->except('files');

        return [
            ...$data,
            'rush' => $this->boolean('rush'),
            'notarization' => $this->boolean('notarization') || $this->boolean('apostille'),
            'apostille' => $this->boolean('apostille'),
            'shipping_method' => $data['shipping_method'] ?? null,
        ];
    }
}
