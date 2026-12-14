<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use Illuminate\Foundation\Http\FormRequest;

class DeclineAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('linguist')?->can('respond', $this->route('assignment'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Tell us briefly why, so we can find someone else.'];
    }
}
