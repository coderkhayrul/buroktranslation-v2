<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Services\Orders\OrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(OrderService::TABS)],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array{tab: string, q: ?string} */
    public function filters(): array
    {
        return [
            'tab' => $this->validated('tab') ?? 'all',
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
        ];
    }
}
