<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Http\Requests\Admin\Content\Concerns\ValidatesSeoMeta;
use App\Models\CmsPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCmsPageRequest extends FormRequest
{
    use ValidatesSeoMeta;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', CmsPage::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('title')),
        ]);
    }

    public function rules(): array
    {
        $ignore = $this->route('page')?->getKey();

        return [
            'type' => ['required', Rule::enum(CmsPageType::class)],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('cms_pages', 'slug')->where('type', $this->input('type'))->ignore($ignore)],
            'category' => ['nullable', 'string', 'max:40'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime_type', 'like', 'image/%'))],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            ...$this->seoRules(),
        ];
    }

    public function messages(): array
    {
        return ['slug.unique' => 'Another page of this type already uses this URL.', 'slug.regex' => 'Use lowercase letters, numbers and dashes.'];
    }

    public function attributes(): array
    {
        return ['slug' => 'URL slug', 'featured_media_id' => 'featured image', 'published_at' => 'publish date', ...$this->seoAttributes()];
    }

    /** @return array<string, mixed> */
    public function pageData(): array
    {
        return [
            ...$this->safe()->only(['type', 'title', 'slug', 'body', 'status']),
            'category' => filled($this->validated('category')) ? trim((string) $this->validated('category')) : null,
            'excerpt' => filled($this->validated('excerpt')) ? trim((string) $this->validated('excerpt')) : null,
            'featured_media_id' => filled($this->validated('featured_media_id')) ? (int) $this->validated('featured_media_id') : null,
            'published_at' => filled($this->validated('published_at')) ? $this->date('published_at', null, config('app.display_timezone', 'UTC'))?->utc() : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            ...$this->seoData(),
        ];
    }
}
