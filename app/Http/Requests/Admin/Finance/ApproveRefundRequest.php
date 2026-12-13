<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use App\Enums\PaymentGateway;
use Illuminate\Foundation\Http\FormRequest;

class ApproveRefundRequest extends FormRequest
{
    use MoneyInput;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('decide', $this->route('refund'));
    }

    public function rules(): array
    {
        $bank = $this->route('refund')?->payment?->gateway === PaymentGateway::BankTransfer;

        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'transfer_reference' => [$bank ? 'required' : 'nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['transfer_reference' => 'reference of the transfer you sent'];
    }

    public function amountCents(): int
    {
        return (int) $this->cents('amount');
    }
}
