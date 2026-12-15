<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

/** Order number + email on the tracking page. */
class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $number = mb_strtoupper(preg_replace('/\s+/', '', (string) $this->input('order')) ?? '');

        if (preg_match('/^BT-?(\d{6})$/', $number, $m) === 1) {
            $number = 'BT-'.$m[1];
        }

        $this->merge(['order' => $number, 'email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'order' => ['required', 'string', 'regex:/^BT-\d{6}$/'],
            'email' => ['required', 'email:rfc', 'max:190'],
        ];
    }

    public function messages(): array
    {
        return [
            'order.required' => 'Order numbers look like BT-123456.',
            'order.regex' => 'Order numbers look like BT-123456.',
            'email.required' => 'Enter a valid email, like name@example.com.',
            'email.email' => 'Enter a valid email, like name@example.com.',
        ];
    }
}
