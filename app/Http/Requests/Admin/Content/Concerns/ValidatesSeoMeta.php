<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content\Concerns;

use Illuminate\Validation\Rule;

/** Per-item SEO fields shared by pages and blog posts. */
trait ValidatesSeoMeta
{
    /** @return array<string, list<mixed>> */
    protected function seoRules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:120'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'og_title' => ['nullable', 'string', 'max:120'],
            'og_description' => ['nullable', 'string', 'max:320'],
            'og_image_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime_type', 'like', 'image/%'))],
            'noindex' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    protected function seoData(): array
    {
        $text = fn (string $key): ?string => filled($this->validated($key)) ? trim((string) $this->validated($key)) : null;

        return [
            'meta_title' => $text('meta_title'),
            'meta_description' => $text('meta_description'),
            'canonical_url' => $text('canonical_url'),
            'og_title' => $text('og_title'),
            'og_description' => $text('og_description'),
            'og_image_id' => filled($this->validated('og_image_id')) ? (int) $this->validated('og_image_id') : null,
            'noindex' => $this->boolean('noindex'),
        ];
    }

    /** @return array<string, string> */
    protected function seoAttributes(): array
    {
        return [
            'meta_title' => 'meta title',
            'meta_description' => 'meta description',
            'canonical_url' => 'canonical URL',
            'og_title' => 'social title',
            'og_description' => 'social description',
            'og_image_id' => 'social image',
        ];
    }
}
