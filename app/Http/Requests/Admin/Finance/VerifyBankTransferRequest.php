<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;

class VerifyBankTransferRequest extends FormRequest
{
    use MoneyInput;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('verify', $this->route('payment'));
    }

    public function rules(): array
    {
        return [
            'amount_received' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:10000000'],
            'bank_reference' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['amount_received' => 'amount received', 'bank_reference' => 'bank reference'];
    }

    public function amountCents(): int
    {
        return (int) $this->cents('amount_received');
    }
}
