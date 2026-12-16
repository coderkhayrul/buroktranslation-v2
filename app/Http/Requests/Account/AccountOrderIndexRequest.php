<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Services\Account\AccountOrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Order list tab in the customer portal. */
class AccountOrderIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return ['tab' => ['nullable', Rule::in(array_keys(AccountOrderService::TABS))]];
    }

    public function tab(): string
    {
        return (string) ($this->validated('tab') ?? 'all');
    }
}
