<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\DocumentCategory;
use App\Enums\ServiceType;
use App\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreDocumentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', DocumentType::class);
    }

    /** A blank slug is made from the name. */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('name')),
            'icon' => trim((string) $this->input('icon')) ?: 'fa-file-lines',
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('document_types', 'slug')->ignore($this->route('document_type')?->getKey())],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            // A Font Awesome solid icon name, e.g. fa-passport.
            'icon' => ['required', 'string', 'max:40', 'regex:/^fa-[a-z0-9]+(-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'default_service_type' => ['required', Rule::enum(ServiceType::class)],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Another document type already uses this web address.',
            'icon.regex' => 'Use a Font Awesome icon name like fa-passport.',
        ];
    }

    public function attributes(): array
    {
        return ['default_service_type' => 'default service'];
    }

    /** @return array<string, mixed> */
    public function documentTypeData(): array
    {
        $data = $this->safe()->only(['name', 'slug', 'category', 'icon', 'description', 'default_service_type']);
        $data['description'] = blank($data['description'] ?? null) ? null : trim($data['description']);

        return [
            ...$data,
            'is_featured' => $this->boolean('is_featured'),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => (int) $this->input('sort_order', 0),
        ];
    }
}
