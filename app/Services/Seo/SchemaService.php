<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Services\Settings\SettingService;
use Illuminate\Support\Collection;

/** schema.org JSON-LD: Article, FAQPage, BreadcrumbList, WebPage types, Service, AggregateRating, Blog and ItemList. */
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

    /** @param array<string, ?string> $crumbs label => URL (the last one may be null: the current page) */
    public function breadcrumbs(array $crumbs): array
    {
        $items = [];
        $position = 1;

        $last = array_key_last($crumbs);

        foreach ($crumbs as $label => $url) {
            // A middle crumb without a page of its own ("Legal", "Help") is left out of the trail.
            if ($url === null && $label !== $last) {
                continue;
            }

            $items[] = ['@type' => 'ListItem', 'position' => $position++, 'name' => (string) $label, 'item' => $url ?? url()->current()];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** A WebPage of a given schema.org type (AboutPage, ContactPage, CollectionPage, FAQPage…). */
    public function webPage(string $type, string $name, string $description, ?string $url = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $name,
            'description' => $description,
            'url' => $url ?? url()->current(),
            'isPartOf' => ['@id' => url('/').'#website'],
        ];
    }

    /** A translation service with its starting price. */
    public function service(string $name, string $description, float $price, string $unit, ?string $url = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $name,
            'serviceType' => 'Translation',
            'description' => $description,
            'url' => $url ?? url()->current(),
            'provider' => ['@id' => url('/').'#organization'],
            'areaServed' => 'Worldwide',
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'USD',
                'price' => number_format($price, 2, '.', ''),
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($price, 2, '.', ''), 'priceCurrency' => 'USD', 'unitText' => $unit],
            ],
        ];
    }

    /**
     * The organization's rating from published reviews, with a sample of them.
     *
     * @param  iterable<\App\Models\Review>  $reviews
     */
    public function aggregateRating(float $average, int $count, iterable $reviews): array
    {
        $items = [];

        foreach ($reviews as $review) {
            $items[] = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review->author_name],
                'datePublished' => $review->created_at?->toDateString(),
                'name' => $review->title,
                'reviewBody' => $review->body,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5, 'worstRating' => 1],
            ];
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => (string) $this->settings->get('general.site_name', config('app.name')),
            'aggregateRating' => $count > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => $average, 'reviewCount' => $count, 'bestRating' => 5, 'worstRating' => 1] : null,
            'review' => $items ?: null,
        ]);
    }

    /** @param iterable<BlogPost> $posts */
    public function blog(string $name, string $description, iterable $posts): array
    {
        $items = [];

        foreach ($posts as $post) {
            $items[] = array_filter([
                '@type' => 'BlogPosting',
                'headline' => mb_substr($post->title, 0, 110),
                'url' => $post->url(),
                'datePublished' => $post->published_at?->toAtomString(),
                'image' => $post->ogImageUrl(),
            ]);
        }

        return ['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => $name, 'description' => $description, 'url' => url()->current(), 'blogPost' => $items];
    }

    /** @param list<array{name: string, url: string}> $items */
    public function itemList(string $name, array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $name,
            'numberOfItems' => count($items),
            'itemListElement' => array_map(fn (array $item, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['name'], 'url' => $item['url']], $items, array_keys($items)),
        ];
    }

    /** Safe inside <script type="application/ld+json"> (no "</script>" breakout). */
    public static function encode(array $schema, bool $pretty = false): string
    {
        return (string) json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | ($pretty ? JSON_PRETTY_PRINT : 0));
    }
}
