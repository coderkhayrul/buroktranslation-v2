<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Customers;

use App\Enums\CustomerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(CustomerStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function status(): CustomerStatus
    {
        return CustomerStatus::from((string) $this->validated('status'));
    }
}
