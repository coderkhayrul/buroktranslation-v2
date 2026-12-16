<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** A customer reviews a delivered order. */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
            'author_location' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Choose a star rating.',
            'title.required' => 'Give your review a short title.',
            'body.required' => 'Tell other customers how it went.',
            'body.min' => 'Write at least a couple of sentences.',
        ];
    }
}
