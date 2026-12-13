<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

class MarkPayoutPaidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('settle', $this->route('payout'));
    }

    public function rules(): array
    {
        return ['paid_reference' => ['required', 'string', 'max:100']];
    }

    public function messages(): array
    {
        return ['paid_reference.required' => 'Enter the reference of the transfer you sent.'];
    }
}
