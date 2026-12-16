<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\CmsPageType;
use App\Enums\LinguistStatus;
use App\Enums\OrderPurpose;
use App\Enums\OrderStatus;
use App\Models\CmsPage;
use App\Models\DocumentType;
use App\Models\Faq;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\Review;
use App\Services\Pricing\Money;
use App\Services\Settings\SettingService;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;

/**
 * Everything the homepage shows that comes from the database or settings:
 * rating and stats, prices, languages, document types, use-case tabs, featured reviews,
 * calculator options and homepage FAQs. Counters are cached for 10 minutes.
 */
class HomepageService
{
    /** Tab icons for the use-case slugs the site ships with; others get a generic icon. */
    private const CASE_ICONS = [
        'immigration' => 'fa-passport',
        'academic' => 'fa-graduation-cap',
        'legal' => 'fa-scale-balanced',
        'business' => 'fa-briefcase',
        'medical' => 'fa-stethoscope',
    ];

    /** Design photos for those slugs, used until a featured image is chosen. */
    private const CASE_IMAGES = [
        'immigration' => 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=900&h=640&fit=crop',
        'academic' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=900&h=640&fit=crop',
        'legal' => 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?w=900&h=640&fit=crop',
        'business' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=900&h=640&fit=crop',
        'medical' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=900&h=640&fit=crop',
    ];

    public function __construct(
        private readonly SettingService $settings,
        private readonly Cache $cache,
    ) {}

    /** @return array<string, mixed> */
    public function data(): array
    {
        $languages = Language::query()->active()->ordered()->get(['id', 'name_en', 'name_native', 'code', 'is_popular']);

        return [
            'rating' => $this->rating(),
            'stats' => $this->stats($languages->count()),
            'pricing' => $this->prices(),
            'popularLanguages' => $languages->where('is_popular', true)->take(16)->values(),
            'languages' => $languages,
            'languageCount' => $languages->count(),
            'documentTypes' => $this->documentTypes(),
            'useCases' => $this->useCases(),
            'reviews' => $this->featuredReviews(),
            'faqs' => Faq::query()->homepage()->ordered()->limit(8)->get(['id', 'question', 'answer']),
        ];
    }

    /** Featured document types (Catalogue -> Document types); the first 8 active ones until some are featured. @return Collection<int, DocumentType> */
    public function documentTypes(): Collection
    {
        $columns = ['id', 'name', 'slug', 'icon'];
        $featured = DocumentType::query()->active()->where('is_featured', true)->ordered()->limit(8)->get($columns);

        return $featured->isNotEmpty() ? $featured : DocumentType::query()->active()->ordered()->limit(8)->get($columns);
    }

    /** @return array{average: float, count: int} average of published reviews */
    public function rating(): array
    {
        return $this->cache->remember('home.rating.v1', now()->addMinutes(10), function (): array {
            $row = Review::query()->published()->toBase()->selectRaw('count(*) as total, avg(rating) as average')->first();

            return ['average' => round((float) $row->average, 1), 'count' => (int) $row->total];
        });
    }

    /** @return list<array{value: int, suffix: string, label: string}> */
    public function stats(int $languageCount): array
    {
        $counts = $this->cache->remember('home.stats.v1', now()->addMinutes(10), fn (): array => [
            'documents' => Order::query()->where('status', OrderStatus::Delivered->value)->count(),
            'linguists' => Linguist::query()->status(LinguistStatus::Approved)->count(),
        ]);

        return [
            $this->stat($counts['documents'], 'Documents translated'),
            ['value' => $languageCount, 'suffix' => '+', 'label' => 'Languages'],
            $this->stat($counts['linguists'], 'Certified linguists'),
            ['value' => 100, 'suffix' => '%', 'label' => 'USCIS acceptance'],
        ];
    }

    /** Display prices from Settings -> Pricing ("$22", "$0.08", "+$19.95", "+50%"), plus raw numbers for the calculator. */
    public function prices(): array
    {
        $p = $this->settings->group('pricing');
        $rate = fn (string $key): string => Money::displayPrice((string) $p[$key]);

        return [
            'certified' => $rate('certified_page_rate'),
            'standard' => $rate('standard_word_rate'),
            'notarization' => $rate('notarization_fee'),
            'apostille' => $rate('apostille_fee'),
            'rush_percent' => (int) $p['rush_surcharge_percent'],
            'calculator' => [
                'certified' => (float) $p['certified_page_rate'],
                'standard' => (float) $p['standard_word_rate'],
                'minimum' => (float) $p['standard_minimum'],
                'rush' => 1 + ((int) $p['rush_surcharge_percent'] / 100),
                'notarization' => (float) $p['notarization_fee'],
                'apostille' => (float) $p['apostille_fee'],
            ],
        ];
    }

    /** Published use cases as tabs. @return Collection<int, array<string, mixed>> */
    public function useCases(): Collection
    {
        return CmsPage::query()->with('featuredMedia')
            ->where('type', CmsPageType::UseCase->value)
            ->published()
            ->orderBy('sort_order')->orderBy('title')
            ->limit(6)
            ->get()
            ->map(fn (CmsPage $page): array => [
                'id' => 'case-'.$page->slug,
                'tab' => $page->title,
                'heading' => $page->seoTitle(),
                'summary' => $page->excerpt,
                'points' => $this->listItems($page->body),
                'icon' => self::CASE_ICONS[$page->slug] ?? 'fa-circle-check',
                'image' => $page->featuredMedia?->url() ?? self::CASE_IMAGES[$page->slug] ?? null,
                'image_alt' => $page->featuredMedia?->alt ?? $page->title,
                'url' => $page->url(),
                'order_url' => OrderPurpose::tryFrom($page->slug) !== null
                    ? route('order', ['service' => 'certified', 'purpose' => $page->slug])
                    : null,
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function featuredReviews(): Collection
    {
        return Review::query()->featured()
            ->with(['order:id,service_type,source_language_id,target_language_id,purpose', 'order.source:id,name_en', 'order.target:id,name_en'])
            ->latest('moderated_at')->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Review $review): array => [
                'rating' => $review->rating,
                'body' => $review->body,
                'author' => $review->author_name,
                'detail' => $review->order?->source && $review->order->target ? $review->order->source->name_en.' to '.$review->order->target->name_en : ($review->author_location ?? 'Verified order'),
            ]);
    }

    /** Plain-text <li> items from sanitized HTML, for the design's check lists. @return list<string> */
    private function listItems(?string $html): array
    {
        preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', (string) $html, $matches);

        return array_values(array_filter(array_map(
            fn (string $item): string => trim(html_entity_decode(strip_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $matches[1],
        )));
    }

    /** 240,000 -> 240 "k+"; 1,200 -> 1,200 "+". @return array{value: int, suffix: string, label: string} */
    private function stat(int $count, string $label): array
    {
        return $count >= 10_000
            ? ['value' => intdiv($count, 1000), 'suffix' => 'k+', 'label' => $label]
            : ['value' => $count, 'suffix' => '+', 'label' => $label];
    }
}
