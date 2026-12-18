<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\CmsPageType;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Services\Settings\SettingService;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Carbon;

/**
 * sitemap.xml and robots.txt. The sitemap lists the fixed public routes (minus any the team set to noindex
 * in Content -> Pages) plus every published, indexable blog post; it is cached and rebuilt when content changes.
 */
class SitemapService
{
    private const CACHE_KEY = 'seo.sitemap.v3';

    /** Fixed public routes (route name => [changefreq, priority]). */
    private const ROUTES = [
        'home' => ['daily', '1.0'],
        'order' => ['weekly', '0.9'],
        'pages.certified' => ['weekly', '0.9'],
        'pages.standard' => ['weekly', '0.9'],
        'pages.pricing' => ['weekly', '0.9'],
        'pages.languages' => ['monthly', '0.8'],
        'pages.documents' => ['monthly', '0.8'],
        'pages.use-cases' => ['monthly', '0.8'],
        'pages.industries' => ['monthly', '0.8'],
        'pages.reviews' => ['daily', '0.7'],
        'blog.index' => ['daily', '0.7'],
        'pages.faq' => ['weekly', '0.7'],
        'pages.about' => ['monthly', '0.6'],
        'pages.contact' => ['monthly', '0.6'],
        'translator' => ['monthly', '0.6'],
        'track' => ['monthly', '0.4'],
        'pages.sitemap' => ['monthly', '0.3'],
        'pages.privacy' => ['yearly', '0.3'],
        'pages.refund' => ['yearly', '0.3'],
        'pages.terms' => ['yearly', '0.3'],
    ];

    public function __construct(private readonly Cache $cache, private readonly SettingService $settings) {}

    /** @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}> */
    public function entries(): array
    {
        return $this->cache->remember(self::CACHE_KEY, now()->addHour(), fn (): array => $this->build());
    }

    public function flush(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    /** robots.txt: the admin's directives, plus a Sitemap line. */
    public function robotsTxt(): string
    {
        $rules = trim(str_replace("\r\n", "\n", (string) $this->settings->get('seo.robots_txt', '')));

        if ($rules === '') {
            $rules = "User-agent: *\nDisallow: /admin\nDisallow: /account\nDisallow: /linguist";
        }

        if (! preg_match('/^\s*sitemap\s*:/im', $rules)) {
            $rules .= "\n\nSitemap: ".url('/sitemap.xml');
        }

        return $rules."\n";
    }

    /** @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}> */
    private function build(): array
    {
        $entries = [];

        foreach (self::ROUTES as $name => [$freq, $priority]) {
            $entries[] = ['loc' => route($name), 'lastmod' => null, 'changefreq' => $freq, 'priority' => $priority];
        }

        // Content -> Pages entries only change SEO / text of the fixed pages above (use cases and industries are
        // sections of /use-cases and /industries), so they add a lastmod, or drop a page the team marked noindex.
        $fixed = collect($entries)->keyBy('loc');

        CmsPage::query()->published()->where('type', CmsPageType::Page->value)->get(['id', 'type', 'slug', 'noindex', 'canonical_url', 'status', 'published_at', 'updated_at'])
            ->each(function (CmsPage $page) use ($fixed): void {
                $loc = $page->url();

                if ($fixed->has($loc)) {
                    $fixed->put($loc, $page->isIndexable() ? [...$fixed->get($loc), 'lastmod' => $this->date($page->updated_at)] : null);
                }
            });

        $entries = $fixed->filter()->values()->all();

        BlogPost::query()->published()->where('noindex', false)->latest('published_at')
            ->each(function (BlogPost $post) use (&$entries): void {
                if ($post->isIndexable()) {
                    $entries[] = ['loc' => $post->url(), 'lastmod' => $this->date($post->updated_at), 'changefreq' => 'monthly', 'priority' => '0.6'];
                }
            });

        return $entries;
    }

    private function date(?Carbon $date): ?string
    {
        return $date?->toAtomString();
    }
}
