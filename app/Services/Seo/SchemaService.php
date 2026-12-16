<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Services\Settings\SettingService;
use Illuminate\Support\Collection;

/** schema.org JSON-LD for blog posts (Article) and FAQ lists (FAQPage). */
class SchemaService
{
    public function __construct(private readonly SettingService $settings) {}

    /** @return array<string, mixed> */
    public function article(BlogPost $post): array
    {
        $post->loadMissing(['author:id,name', 'featuredMedia', 'ogImage', 'category:id,name']);
        $siteName = (string) $this->settings->get('general.site_name', config('app.name'));
        $logo = $this->settings->imageUrl('general.logo');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => mb_substr($post->seoTitle(), 0, 110),
            'description' => $post->seoDescription() ?: null,
            'image' => $post->ogImageUrl() ? [$post->ogImageUrl()] : null,
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'articleSection' => $post->category?->name,
            'wordCount' => str_word_count(strip_tags((string) $post->body)) ?: null,
            'author' => ['@type' => $post->author ? 'Person' : 'Organization', 'name' => $post->author?->name ?? $siteName],
            'publisher' => array_filter([
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => $logo ? ['@type' => 'ImageObject', 'url' => $logo] : null,
            ]),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post->canonicalUrl()],
        ], fn (mixed $value): bool => $value !== null);
    }

    /** @param Collection<int, Faq> $faqs */
    public function faqPage(Collection $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn (Faq $faq): array => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
            ])->values()->all(),
        ];
    }

    /** Safe inside <script type="application/ld+json"> (no "</script>" breakout). */
    public static function encode(array $schema, bool $pretty = false): string
    {
        return (string) json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | ($pretty ? JSON_PRETTY_PRINT : 0));
    }
}
