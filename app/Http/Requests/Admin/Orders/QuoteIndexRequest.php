<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use Illuminate\Foundation\Http\FormRequest;

/** Search and status filter, shared by the quotes and shipping lists. */
class QuoteIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
        ];
    }

    /** @return array{q: ?string, status: ?string} */
    public function filters(): array
    {
        return [
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
            'status' => $this->validated('status'),
        ];
    }
}
