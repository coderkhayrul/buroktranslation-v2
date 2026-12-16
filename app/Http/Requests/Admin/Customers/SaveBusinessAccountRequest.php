<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Customers;

use App\Enums\BusinessAccountStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create or update a business account in the admin panel. The owner is chosen only when creating. */
class SaveBusinessAccountRequest extends FormRequest
{
    public const MONEY = 'regex:/^\d{1,5}(\.\d{1,2})?$/';
    public const RATE = 'regex:/^\d{1,3}(\.\d{1,4})?$/';

    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['net_terms' => $this->boolean('net_terms')]);
    }

    public function rules(): array
    {
        $creating = $this->route('businessAccount') === null;

        return [
            'owner_email' => $creating ? ['required', 'email:rfc', 'max:190'] : ['prohibited'],
            'name' => ['required', 'string', 'max:150'],
            'billing_email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s.]+$/'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'address_line' => ['nullable', 'string', 'max:190'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
            'page_rate' => ['nullable', self::MONEY, 'not_in:0,0.0,0.00'],
            'word_rate' => ['nullable', self::RATE, 'not_in:0,0.0,0.00,0.000,0.0000'],
            'net_terms' => ['boolean'],
            'net_terms_days' => ['required', 'integer', 'min:7', 'max:90'],
            'seat_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', Rule::enum(BusinessAccountStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'page_rate.regex' => 'Enter a price like 18.50.',
            'page_rate.not_in' => 'Leave it empty to use the standard price.',
            'word_rate.regex' => 'Enter a price like 0.09 (up to 4 decimals).',
            'word_rate.not_in' => 'Leave it empty to use the standard price.',
        ];
    }
}
