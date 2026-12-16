<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Enums\ContentStatus;
use App\Http\Requests\Admin\Content\Concerns\ValidatesSeoMeta;
use App\Models\BlogPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBlogPostRequest extends FormRequest
{
    use ValidatesSeoMeta;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', BlogPost::class);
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
        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blog_posts', 'slug')->ignore($this->route('post')?->getKey())],
            'blog_category_id' => ['nullable', 'integer', Rule::exists('blog_categories', 'id')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime_type', 'like', 'image/%'))],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
            ...$this->seoRules(),
        ];
    }

    public function messages(): array
    {
        return ['slug.unique' => 'Another post already uses this URL.', 'slug.regex' => 'Use lowercase letters, numbers and dashes.'];
    }

    public function attributes(): array
    {
        return ['slug' => 'URL slug', 'blog_category_id' => 'category', 'featured_media_id' => 'featured image', 'published_at' => 'publish date', ...$this->seoAttributes()];
    }

    /** @return array<string, mixed> */
    public function postData(): array
    {
        return [
            ...$this->safe()->only(['title', 'slug', 'body', 'status']),
            'blog_category_id' => filled($this->validated('blog_category_id')) ? (int) $this->validated('blog_category_id') : null,
            'excerpt' => filled($this->validated('excerpt')) ? trim((string) $this->validated('excerpt')) : null,
            'featured_media_id' => filled($this->validated('featured_media_id')) ? (int) $this->validated('featured_media_id') : null,
            'published_at' => filled($this->validated('published_at')) ? $this->date('published_at', null, config('app.display_timezone', 'UTC'))?->utc() : null,
            ...$this->seoData(),
        ];
    }
}
