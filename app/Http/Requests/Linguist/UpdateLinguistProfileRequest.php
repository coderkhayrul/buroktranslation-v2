<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use App\Http\Requests\Admin\Linguists\LanguagePairRules;
use Illuminate\Foundation\Http\FormRequest;

/** What a linguist can change about themselves: language pairs, weekly capacity and phone. */
class UpdateLinguistProfileRequest extends FormRequest
{
    use LanguagePairRules;

    public function authorize(): bool
    {
        return $this->user('linguist') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareLanguagePairs();
    }

    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]+$/'],
            'weekly_capacity_pages' => ['required', 'integer', 'between:0,2000'],
            ...$this->pairRules(),
        ];
    }

    public function messages(): array
    {
        return $this->pairMessages();
    }

    /** @return array{pairs: list<array{source_language_id: int, target_language_id: int}>, weekly_capacity_pages: int, phone: ?string} */
    public function profileData(): array
    {
        return [
            'pairs' => $this->validatedPairs(),
            'weekly_capacity_pages' => (int) $this->validated('weekly_capacity_pages'),
            'phone' => $this->validated('phone'),
        ];
    }
}
