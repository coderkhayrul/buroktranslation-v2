<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use Illuminate\Foundation\Http\FormRequest;

/** Search and filters for the finance lists (each list uses the ones it needs). */
class FinanceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // each controller checks its own policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'gateway' => ['nullable', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'type' => ['nullable', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'month' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /** @return array{q: ?string, status: ?string, gateway: ?string, type: ?string, month: ?string} */
    public function filters(): array
    {
        $values = $this->validated();

        return [
            'q' => filled($values['q'] ?? null) ? trim($values['q']) : null,
            'status' => $values['status'] ?? null,
            'gateway' => $values['gateway'] ?? null,
            'type' => $values['type'] ?? null,
            'month' => $values['month'] ?? null,
        ];
    }
}
