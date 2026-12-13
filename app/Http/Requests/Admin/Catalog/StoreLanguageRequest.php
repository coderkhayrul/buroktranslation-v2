<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', Language::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name_en' => trim((string) $this->input('name_en')),
            'name_native' => trim((string) $this->input('name_native')),
            'code' => trim((string) $this->input('code')),
        ]);
    }

    public function rules(): array
    {
        $ignore = $this->route('language')?->getKey();

        return [
            'name_en' => ['required', 'string', 'max:80', Rule::unique('languages', 'name_en')->ignore($ignore)],
            'name_native' => ['required', 'string', 'max:80'],
            // BCP 47: "es", "pt-BR", "zh-Hans", "es-419".
            'code' => ['required', 'string', 'max:16', 'regex:/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-([A-Z]{2}|\d{3}))?$/', Rule::unique('languages', 'code')->ignore($ignore)],
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use a language code like es, pt-BR or zh-Hans.',
            'code.unique' => 'Another language already uses this code.',
            'name_en.unique' => 'This language is already in the list.',
        ];
    }

    public function attributes(): array
    {
        return ['name_en' => 'English name', 'name_native' => 'native name'];
    }

    /** @return array<string, mixed> */
    public function languageData(): array
    {
        return [
            ...$this->safe()->only(['name_en', 'name_native', 'code']),
            'is_popular' => $this->boolean('is_popular'),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ];
    }
}
