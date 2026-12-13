<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use App\Enums\Specialization;
use App\Services\Pricing\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLinguistRequest extends FormRequest
{
    use LanguagePairRules;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('linguist'));
    }

    protected function prepareForValidation(): void
    {
        $this->prepareLanguagePairs();
        $this->merge(['nda_signed' => $this->boolean('nda_signed'), 'is_available' => $this->boolean('is_available')]);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]+$/'],
            'country' => ['nullable', 'string', 'max:60'],
            'specializations' => ['nullable', 'array'],
            'specializations.*' => [Rule::enum(Specialization::class)],
            'weekly_capacity_pages' => ['required', 'integer', 'between:0,2000'],
            'page_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000'],
            'word_rate' => ['nullable', 'numeric', 'decimal:0,4', 'min:0', 'max:10'],
            'nda_signed' => ['boolean'],
            'is_available' => ['boolean'],
            ...$this->pairRules(),
        ];
    }

    public function messages(): array
    {
        return $this->pairMessages();
    }

    /** @return array<string, mixed> */
    public function profileData(): array
    {
        $data = $this->safe()->except(['page_rate', 'word_rate', 'pairs']);
        $data['last_name'] ??= '';
        $data['specializations'] = array_values(array_unique($data['specializations'] ?? []));
        $data['page_rate_micros'] = filled($this->validated('page_rate')) ? Money::toMicros((string) $this->validated('page_rate')) : null;
        $data['word_rate_micros'] = filled($this->validated('word_rate')) ? Money::toMicros((string) $this->validated('word_rate')) : null;
        $data['pairs'] = $this->validatedPairs();

        return $data;
    }
}
