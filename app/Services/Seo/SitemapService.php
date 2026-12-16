<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Services\Settings\SettingService;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Carbon;

/**
 * sitemap.xml and robots.txt. The sitemap lists the fixed public routes plus every published,
 * indexable page, use case, industry and blog post; it is cached and rebuilt when content changes.
 */
class SitemapService
{
    private const CACHE_KEY = 'seo.sitemap.v1';

    /** Fixed public routes (route name => [changefreq, priority]). */
    private const ROUTES = [
        'home' => ['daily', '1.0'],
        'order' => ['weekly', '0.9'],
        'translator' => ['monthly', '0.6'],
        'track' => ['monthly', '0.4'],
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

        CmsPage::query()->published()->where('noindex', false)->orderBy('type')->orderBy('sort_order')->orderBy('id')
            ->each(function (CmsPage $page) use (&$entries): void {
                if ($page->isIndexable()) {
                    $entries[] = ['loc' => $page->url(), 'lastmod' => $this->date($page->updated_at), 'changefreq' => 'monthly', 'priority' => '0.7'];
                }
            });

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
