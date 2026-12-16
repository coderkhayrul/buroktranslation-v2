<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** A customer asks for changes to a delivered order. */
class RequestRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'min:10', 'max:2000']];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Tell us what should change.',
            'body.min' => 'Tell us a little more: which page, and what should it say?',
        ];
    }
}
