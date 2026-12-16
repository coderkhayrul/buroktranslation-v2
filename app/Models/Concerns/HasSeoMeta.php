<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-item SEO metadata (meta_title, meta_description, canonical_url, og_title, og_description, og_image_id, noindex).
 * Each falls back to the item's own title / excerpt / featured image when empty.
 */
trait HasSeoMeta
{
    /** @var list<string> */
    public const SEO_FIELDS = ['meta_title', 'meta_description', 'canonical_url', 'og_title', 'og_description', 'og_image_id', 'noindex'];

    /** @return BelongsTo<Media, $this> */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    abstract public function url(): string;

    public function seoTitle(): string
    {
        return (string) ($this->meta_title ?: $this->title);
    }

    public function seoDescription(): string
    {
        return (string) ($this->meta_description ?: $this->excerpt ?: '');
    }

    public function canonicalUrl(): string
    {
        return (string) ($this->canonical_url ?: $this->url());
    }

    public function ogImageUrl(): ?string
    {
        return ($this->ogImage ?? $this->featuredMedia)?->url();
    }

    /** Values for the frontend seo-meta partial. @return array<string, mixed> */
    public function seoMeta(): array
    {
        return [
            'title' => $this->seoTitle(),
            'description' => $this->seoDescription(),
            'canonical' => $this->canonicalUrl(),
            'robots' => $this->noindex ? 'noindex, follow' : null,
            'og_title' => $this->og_title ?: $this->seoTitle(),
            'og_description' => $this->og_description ?: $this->seoDescription(),
            'og_image' => $this->ogImageUrl(),
        ];
    }

    /** Listed in sitemap.xml: public, indexable, and canonical to itself. */
    public function isIndexable(): bool
    {
        return $this->isPublished() && ! $this->noindex && (blank($this->canonical_url) || rtrim($this->canonical_url, '/') === rtrim($this->url(), '/'));
    }
}
