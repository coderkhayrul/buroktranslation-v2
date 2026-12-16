<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** The address used for printed copies (filled in on the order form). */
class UpdateShippingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        $filled = $this->filled('ship_address_line') || $this->filled('ship_city') || $this->filled('ship_postal_code') || $this->filled('ship_country');
        $rule = $filled ? 'required' : 'nullable';

        return [
            'ship_address_line' => [$rule, 'string', 'max:190'],
            'ship_city' => [$rule, 'string', 'max:100'],
            'ship_postal_code' => [$rule, 'string', 'max:30'],
            'ship_country' => [$rule, 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'ship_address_line.required' => 'Enter the street address.',
            'ship_city.required' => 'Enter the city.',
            'ship_postal_code.required' => 'Enter the postal code.',
            'ship_country.required' => 'Enter the country.',
        ];
    }
}
