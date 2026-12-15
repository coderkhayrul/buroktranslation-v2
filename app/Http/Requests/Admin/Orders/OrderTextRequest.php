<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use Illuminate\Foundation\Http\FormRequest;

/** A note, a revision request or a cancellation reason on an order. */
class OrderTextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('order'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
            'from_customer' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['body.required' => match (true) {
            $this->routeIs('admin.orders.cancel') => 'Say why the order is cancelled.',
            $this->routeIs('admin.orders.revision') => 'Describe what needs to change.',
            default => 'Write the note.',
        }];
    }
}
