<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

class LinguistIndexRequest extends FormRequest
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
            'language' => ['nullable', 'integer', 'min:1'],
            'available' => ['nullable', 'in:0,1'],
        ];
    }

    /** @return array{q: ?string, status: ?string, language: ?int, available: ?bool} */
    public function filters(): array
    {
        $v = $this->validated();

        return [
            'q' => filled($v['q'] ?? null) ? trim($v['q']) : null,
            'status' => $v['status'] ?? null,
            'language' => isset($v['language']) ? (int) $v['language'] : null,
            'available' => isset($v['available']) ? $v['available'] === '1' : null,
        ];
    }
}
