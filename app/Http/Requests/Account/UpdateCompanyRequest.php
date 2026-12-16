<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** The owner edits the company details printed on invoices. */
class UpdateCompanyRequest extends FormRequest
{
    /** Its own error bag: the company form shares field names (phone) with the personal details form. */
    protected $errorBag = 'company';

    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'billing_email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s.]+$/'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'address_line' => ['nullable', 'string', 'max:190'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
        ];
    }
}
