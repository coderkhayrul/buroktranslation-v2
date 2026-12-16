<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Models\BlogCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBlogCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', BlogCategory::class);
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
        $ignore = $this->route('category')?->getKey();

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('blog_categories', 'name')->ignore($ignore)],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blog_categories', 'slug')->ignore($ignore)],
            'description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, mixed> */
    public function categoryData(): array
    {
        return [
            ...$this->safe()->only(['name', 'slug']),
            'description' => filled($this->validated('description')) ? trim((string) $this->validated('description')) : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
