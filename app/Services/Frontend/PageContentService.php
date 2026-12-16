<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Enums\CmsPageType;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Language;
use App\Models\Review;
use App\Services\Content\HomepageService;
use App\Services\Settings\SettingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Content for the fixed pages that isn't a catalogue: about stats, FAQ groups, policy text and the HTML sitemap. */
class PageContentService
{
    public function __construct(private readonly SettingService $settings) {}

    /** A pricing setting as a string ("22.00"). */
    public function rate(string $key): string
    {
        return (string) $this->settings->get('pricing.'.$key, '0');
    }

    /**
     * The about page counters: documents and linguists from the database, plus the company figures.
     *
     * @return array{documents: array{value: int, suffix: string}, linguists: array{value: int, suffix: string}, languages: int}
     */
    public function aboutStats(HomepageService $home): array
    {
        $stats = collect($home->stats(Language::query()->active()->count()))->keyBy('label');

        return [
            'documents' => $stats->get('Documents translated', ['value' => 0, 'suffix' => '+']),
            'linguists' => $stats->get('Certified linguists', ['value' => 0, 'suffix' => '+']),
            'languages' => (int) ($stats->get('Languages')['value'] ?? 0),
        ];
    }

    /**
     * Published FAQs grouped by topic, in topic order (questions without a topic go last, under "General").
     *
     * @param  Collection<int, Faq>  $faqs
     * @return Collection<int, array{key: string, name: string, icon: string, faqs: Collection<int, array{anchor: string, question: string, answer: string}>}>
     */
    public function faqGroups(Collection $faqs): Collection
    {
        $icons = (array) config('frontend.faq_icons', []);
        $order = FaqCategory::query()->ordered()->pluck('id')->flip();

        return $faqs->groupBy(fn (Faq $faq): int => (int) $faq->faq_category_id)
            ->sortBy(fn (Collection $group, int $id): int => $id === 0 ? PHP_INT_MAX : (int) ($order[$id] ?? PHP_INT_MAX - 1))
            ->map(function (Collection $group) use ($icons): array {
                $category = $group->first()->category;
                $key = $category?->slug ?? 'general';

                return [
                    'key' => $key,
                    'name' => $category?->name ?? 'General',
                    'icon' => $icons[$key] ?? 'fa-circle-question',
                    'faqs' => $group->map(fn (Faq $faq): array => ['anchor' => $this->faqAnchor($faq), 'question' => $faq->question, 'answer' => $faq->answer])->values(),
                ];
            })->values();
    }

    /** "q-how-do-i-place-an-order": the anchor faq.js deep-links to. */
    public function faqAnchor(Faq $faq): string
    {
        return 'q-'.Str::limit(Str::slug($faq->question), 60, '');
    }

    /**
     * A policy written in Content -> Pages, split into the design's numbered sections at each <h2>.
     *
     * @return array{lead: ?string, updated: Carbon, effective: Carbon, intro: string, sections: list<array{id: string, heading: string, html: string}>}
     */
    public function legal(CmsPage $page): array
    {
        $parts = preg_split('/(<h2\b[^>]*>.*?<\/h2>)/is', (string) $page->body, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $intro = trim((string) array_shift($parts));
        $sections = [];
        $used = [];

        for ($i = 0; $i < count($parts); $i += 2) {
            $heading = trim(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $id = preg_match('/\bid="([a-z0-9-]+)"/i', $parts[$i], $m) === 1 ? $m[1] : (Str::slug($heading) ?: 'section-'.($i / 2 + 1));
            $id = isset($used[$id]) ? $id.'-'.($i / 2 + 1) : $id;
            $used[$id] = true;
            $sections[] = ['id' => $id, 'heading' => $heading, 'html' => trim((string) ($parts[$i + 1] ?? ''))];
        }

        return [
            'lead' => $page->excerpt,
            'updated' => $page->updated_at ?? now(),
            'effective' => $page->published_at ?? $page->created_at ?? now(),
            'intro' => $intro,
            'sections' => $sections,
        ];
    }

    /**
     * The dynamic parts of the HTML sitemap: use cases, industries, FAQ topics, recent posts and the last change.
     *
     * @return array<string, mixed>
     */
    public function sitemapGroups(): array
    {
        $pages = CmsPage::query()->published()->whereIn('type', [CmsPageType::UseCase->value, CmsPageType::Industry->value])
            ->orderBy('sort_order')->orderBy('title')->get(['id', 'type', 'slug', 'title', 'category', 'updated_at']);
        $posts = BlogPost::query()->published()->latest('published_at')->limit(6)->get(['id', 'title', 'slug', 'published_at', 'updated_at']);
        $updated = collect([$pages->max('updated_at'), $posts->max('updated_at'), Faq::query()->published()->max('updated_at')])
            ->filter()->map(fn ($date): Carbon => Carbon::parse($date))->max();

        return [
            'useCases' => $pages->where('type', CmsPageType::UseCase)->whereNotNull('category')->values(),
            'industries' => $pages->where('type', CmsPageType::Industry)->values(),
            'faqTopics' => FaqCategory::query()->ordered()->whereHas('faqs', fn ($q) => $q->published())->get(['id', 'name', 'slug']),
            'posts' => $posts,
            'faqCount' => Faq::query()->published()->count(),
            'reviewCount' => Review::query()->published()->count(),
            'updated' => $updated ?? now(),
        ];
    }
}
