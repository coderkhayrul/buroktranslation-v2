<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Dashboard;

use App\Enums\LinguistStatus;
use App\Models\Assignment;
use App\Models\Linguist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Offer up to 50 selected orders to one approved linguist. */
class BulkAssignOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', Assignment::class);
    }

    protected function prepareForValidation(): void
    {
        $orders = $this->input('orders');

        if (is_array($orders)) {
            $this->merge(['orders' => array_values(array_unique(array_map(fn ($n): string => mb_strtoupper(trim((string) $n)), $orders)))]);
        }
    }

    public function rules(): array
    {
        return [
            'orders' => ['required', 'array', 'min:1', 'max:50'],
            'orders.*' => ['required', 'string', 'max:20', Rule::exists('orders', 'number')],
            'linguist_id' => ['required', 'integer', Rule::exists('linguists', 'id')->where('status', LinguistStatus::Approved->value)],
        ];
    }

    public function messages(): array
    {
        return [
            'orders.required' => 'Select at least one order.',
            'orders.*.exists' => 'One of the selected orders no longer exists.',
            'linguist_id.exists' => 'Choose an approved linguist.',
        ];
    }

    /** @return list<string> */
    public function orderNumbers(): array
    {
        return array_values($this->validated('orders'));
    }

    public function linguist(): Linguist
    {
        return Linguist::query()->findOrFail((int) $this->validated('linguist_id'));
    }
}
