<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Enums\CmsPageType;
use App\Enums\DocumentCategory;
use App\Enums\OrderPurpose;
use App\Models\CmsPage;
use App\Models\DocumentType;
use App\Models\Faq;
use App\Models\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Data for the Solutions pages: by language, by document, by use case and by industry. */
class SolutionsService
{
    /**
     * Active languages for the /languages directory, with the region / letter / search keys solutions.js filters on.
     *
     * @return Collection<int, array{name: string, native: string, code: string, region: string, letter: string, search: string, url: string}>
     */
    public function languages(): Collection
    {
        $regions = (array) config('frontend.language_regions', []);

        return Language::query()->active()->orderBy('name_en')->get(['id', 'name_en', 'name_native', 'code'])
            ->map(fn (Language $language): array => [
                'name' => $language->name_en,
                'native' => $language->name_native ?: $language->name_en,
                'code' => (string) $language->code,
                'region' => $regions[$language->name_en] ?? 'other',
                'letter' => Str::upper(Str::substr(Str::ascii($language->name_en), 0, 1)),
                'search' => Str::lower($language->name_en.' '.($language->name_native ?? '')),
                'url' => route('order', ['from' => $language->name_en]),
            ]);
    }

    /** Region filters that have at least one language. @return array<string, string> key => label */
    public function regions(Collection $languages): array
    {
        $used = $languages->pluck('region')->unique()->all();
        $labels = (array) config('frontend.region_labels', []) + ['other' => 'Other'];

        return array_filter($labels, fn (string $key): bool => in_array($key, $used, true), ARRAY_FILTER_USE_KEY);
    }

    /** @return Collection<int, DocumentType> active document types for /documents, grouped order */
    public function documents(): Collection
    {
        return DocumentType::query()->active()->ordered()->get();
    }

    /** Categories that have documents, in enum order. @return list<DocumentCategory> */
    public function documentCategories(Collection $documents): array
    {
        $used = $documents->map(fn (DocumentType $type): ?string => $type->category?->value)->unique()->all();

        return array_values(array_filter(DocumentCategory::cases(), fn (DocumentCategory $c): bool => in_array($c->value, $used, true)));
    }

    /** Typical length for a document card ("1 to 2 pages"). */
    public function documentPages(DocumentType $type): ?string
    {
        return config('frontend.document_pages.'.$type->name);
    }

    /**
     * Published use cases that have a topic, as /use-cases cards.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function useCases(): Collection
    {
        $topics = (array) config('frontend.use_case_topics', []);
        $icons = (array) config('frontend.use_case_icons', []);

        return CmsPage::query()->where('type', CmsPageType::UseCase->value)->published()->whereNotNull('category')
            ->orderBy('sort_order')->orderBy('title')->get()
            ->map(fn (CmsPage $page): array => [
                'slug' => $page->slug,
                'topic' => $page->category,
                'topic_key' => $topics[$page->category] ?? Str::slug((string) $page->category),
                'icon' => $icons[$page->slug] ?? 'fa-circle-check',
                'title' => $page->title,
                'summary' => (string) $page->excerpt,
                'documents' => $this->listItems($page->body),
                'order_url' => route('order', array_filter([
                    'service' => 'certified',
                    'purpose' => $this->purposeFor($page),
                ])),
            ]);
    }

    /** Topic filters used by at least one use case. @return array<string, string> key => label */
    public function useCaseTopics(Collection $useCases): array
    {
        return $useCases->mapWithKeys(fn (array $case): array => [$case['topic_key'] => $case['topic']])->all();
    }

    /**
     * Published industries as /industries tabs. The body holds an optional leading "<p><strong>60%</strong> faster…</p>"
     * stat, then lists: the first is "What we translate", the second "Why teams choose us" (<strong> = item title).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function industries(): Collection
    {
        $icons = (array) config('frontend.industry_icons', []);
        $images = (array) config('frontend.industry_images', []);

        return CmsPage::query()->with('featuredMedia')->where('type', CmsPageType::Industry->value)->published()
            ->orderBy('sort_order')->orderBy('title')->get()
            ->map(function (CmsPage $page) use ($icons, $images): array {
                $lists = $this->lists($page->body);

                return [
                    'slug' => $page->slug,
                    'label' => $page->title,
                    'icon' => $icons[$page->slug] ?? 'fa-briefcase',
                    'image' => $page->featuredMedia?->url() ?? $images[$page->slug] ?? null,
                    'stat' => $this->stat($page->body),
                    'heading' => $page->og_title ?: $page->title,
                    'summary' => (string) $page->excerpt,
                    'documents' => array_map(fn (array $item): string => $item['text'], $lists[0] ?? []),
                    'why' => $lists[1] ?? [],
                    'team' => 'Talk to our '.Str::lower(Str::before($page->title, ' ')).' team',
                ];
            });
    }

    /** Published FAQs of one FAQ topic (by its slug), for a page's question block. @return Collection<int, Faq> */
    public function faqs(string $categorySlug, int $limit = 6): Collection
    {
        return Faq::query()->published()->ordered()
            ->whereHas('category', fn ($q) => $q->where('slug', $categorySlug))
            ->limit($limit)->get(['id', 'question', 'answer']);
    }

    /** Featured document types (or the first active ones) as chips on the certified page. @return Collection<int, DocumentType> */
    public function documentChips(int $limit = 12): Collection
    {
        $featured = DocumentType::query()->active()->where('is_featured', true)->ordered()->limit($limit)->get();

        return $featured->isNotEmpty() ? $featured : DocumentType::query()->active()->ordered()->limit($limit)->get();
    }

    private function purposeFor(CmsPage $page): ?string
    {
        foreach ([$page->slug, Str::lower((string) $page->category)] as $candidate) {
            if (OrderPurpose::tryFrom($candidate) !== null) {
                return $candidate;
            }
        }

        return match (Str::lower((string) $page->category)) {
            'education' => OrderPurpose::Academic->value,
            'health' => OrderPurpose::Medical->value,
            'work and business' => OrderPurpose::Business->value,
            default => null,
        };
    }

    /** @return array{value: string, label: string}|null */
    private function stat(?string $html): ?array
    {
        if (preg_match('/^\s*<p>\s*<strong>(.*?)<\/strong>(.*?)<\/p>/is', (string) $html, $m) !== 1) {
            return null;
        }

        return ['value' => $this->text($m[1]), 'label' => $this->text($m[2])];
    }

    /** Plain-text <li> items. @return list<string> */
    private function listItems(?string $html): array
    {
        return array_map(fn (array $item): string => $item['text'], array_merge(...($this->lists($html) ?: [[]])));
    }

    /**
     * Each <ul>/<ol> as a list of items: the <strong> part as title, the rest as text, plus a Font Awesome icon if any.
     *
     * @return list<list<array{title: string, text: string, icon: ?string}>>
     */
    private function lists(?string $html): array
    {
        preg_match_all('/<(ul|ol)\b[^>]*>(.*?)<\/\1>/is', (string) $html, $lists);

        return array_map(function (string $list): array {
            preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $list, $items);

            return array_values(array_filter(array_map(function (string $item): ?array {
                $icon = preg_match('/class="fa-solid (fa-[a-z0-9-]+)"/', $item, $i) === 1 ? $i[1] : null;
                $title = preg_match('/<strong>(.*?)<\/strong>/is', $item, $s) === 1 ? $this->text($s[1]) : '';
                $text = $this->text($title !== '' ? (string) preg_replace('/<strong>.*?<\/strong>/is', '', $item, 1) : $item);

                return $title === '' && $text === '' ? null : ['title' => $title, 'text' => $title !== '' && $text === '' ? $title : $text, 'icon' => $icon];
            }, $items[1])));
        }, $lists[2]);
    }

    private function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
