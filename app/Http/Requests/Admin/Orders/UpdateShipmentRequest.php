<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:150'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:80'],
            'courier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9 -]+$/'],
            'tracking_url' => ['nullable', 'url:https', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'tracking_number.regex' => 'Use letters, digits, spaces and dashes only.',
            'tracking_url.url' => 'Enter the full tracking link, starting with https://.',
        ];
    }
}
