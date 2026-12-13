<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use App\Models\LinguistPayout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', LinguistPayout::class);
    }

    public function rules(): array
    {
        return [
            'linguist_id' => ['required', 'integer', Rule::exists('linguists', 'id')],
            'assignments' => ['required', 'array', 'min:1', 'max:500'],
            'assignments.*' => ['integer', 'distinct'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['assignments.required' => 'Choose at least one completed job.'];
    }
}
