<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Enums\CmsPageType;
use App\Models\CmsPage;
use App\Services\Pricing\Money;
use App\Services\Seo\SchemaService;
use App\Services\Settings\SettingService;

/**
 * SEO for the fixed public pages (certified, pricing, about…). Each has built-in defaults; a published
 * Content -> Pages entry with the same slug overrides its title, description, canonical, Open Graph and noindex.
 */
class PageSeoService
{
    public function __construct(private readonly SchemaService $schema, private readonly SettingService $settings) {}

    /** The CMS entry for a fixed page, if the team made one. */
    public function page(string $slug): ?CmsPage
    {
        return CmsPage::query()->with(['ogImage', 'featuredMedia'])
            ->where('type', CmsPageType::Page->value)->where('slug', $slug)->published()->first();
    }

    /**
     * SEO for a fixed page: the defaults in config/frontend.php "pages" (or the given title / description),
     * "| Site name" appended, then the page's CMS overrides.
     *
     * @param  array<string, mixed>  $extra  og_type, og_image, prev, next, published_time…
     * @param  ?CmsPage  $page  the page's CMS entry when the caller already loaded it
     * @return array<string, mixed> for the seo-meta partial
     */
    public function meta(string $slug, array $extra = [], ?string $title = null, ?string $description = null, ?CmsPage $page = null): array
    {
        $defaults = (array) config('frontend.pages.'.$slug, []);
        $meta = [
            'title' => $this->withSiteName($title ?? (string) ($defaults['title'] ?? '')),
            'description' => $description ?? $this->withPrices((string) ($defaults['description'] ?? '')),
            'canonical' => url()->current(),
            ...$extra,
        ];
        $page ??= $this->page($slug);

        if ($page === null) {
            return $meta;
        }

        return [
            ...$meta,
            'title' => $page->meta_title ?: $title,
            'description' => $page->meta_description ?: $description,
            'canonical' => $page->canonical_url ?: $meta['canonical'],
            'robots' => $page->noindex ? 'noindex, follow' : ($meta['robots'] ?? null),
            'og_title' => $page->og_title,
            'og_description' => $page->og_description,
            'og_image' => $page->ogImageUrl() ?? ($meta['og_image'] ?? null),
        ];
    }

    /** "Pricing" -> "Pricing | Burok Translation". */
    public function withSiteName(string $title): string
    {
        $site = (string) $this->settings->get('general.site_name', config('app.name'));

        return $title === '' ? $site : $title.' | '.$site;
    }

    /** Fills ":certified" / ":standard" in default descriptions with the current rates. */
    private function withPrices(string $text): string
    {
        return strtr($text, [
            ':certified' => Money::displayPrice((string) $this->settings->get('pricing.certified_page_rate')),
            ':standard' => Money::displayPrice((string) $this->settings->get('pricing.standard_word_rate')),
        ]);
    }

    /** The page's H1/name without the site suffix, for schema names. */
    public function name(string $slug): string
    {
        return (string) config('frontend.pages.'.$slug.'.title', '');
    }

    /**
     * Encoded JSON-LD for a page: its breadcrumb trail plus any extra schemas.
     *
     * @param  array<string, ?string>  $crumbs  label => URL, ending with the current page
     * @param  list<array<string, mixed>>  $schemas
     * @return list<string>
     */
    public function schemas(array $crumbs, array $schemas = []): array
    {
        return array_map(
            fn (array $schema): string => SchemaService::encode($schema),
            [$this->schema->breadcrumbs(['Home' => route('home'), ...$crumbs]), ...$schemas],
        );
    }
}
