<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Models\FaqCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreFaqCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', FaqCategory::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        $ignore = $this->route('faqCategory')?->getKey();

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('faq_categories', 'name')->ignore($ignore)],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('faq_categories', 'slug')->ignore($ignore)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, mixed> */
    public function categoryData(): array
    {
        return [...$this->safe()->only(['name', 'slug']), 'sort_order' => (int) ($this->validated('sort_order') ?? 0)];
    }
}
