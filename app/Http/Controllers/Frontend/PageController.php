<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Content\FaqService;
use App\Services\Content\HomepageService;
use App\Services\Frontend\PageContentService;
use App\Services\Frontend\PageSeoService;
use App\Services\Frontend\SolutionsService;
use App\Services\Seo\SchemaService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** The fixed marketing and help pages: services, pricing, about, FAQ, contact, policies and the HTML sitemap. */
class PageController extends Controller
{
    public function __construct(
        private readonly PageSeoService $seo,
        private readonly SchemaService $schema,
        private readonly SolutionsService $solutions,
        private readonly PageContentService $content,
    ) {}

    public function certified(): View
    {
        $faqs = $this->solutions->faqs('certified', 4);
        $rate = (float) $this->content->rate('certified_page_rate');

        return view('pages.certified', [
            'documentChips' => $this->solutions->documentChips(),
            'faqs' => $faqs,
            ...$this->page('certified', ['Services' => url('/pricing'), 'Certified translation' => null], [
                $this->schema->service('Certified translation', (string) config('frontend.pages.certified.description'), $rate, 'page'),
                ...$this->faqSchema($faqs),
            ]),
        ]);
    }

    public function standard(): View
    {
        $rate = (float) $this->content->rate('standard_word_rate');

        return view('pages.standard', [
            'faqs' => collect(),
            ...$this->page('standard', ['Services' => url('/pricing'), 'Standard translation' => null], [
                $this->schema->service('Standard translation', (string) config('frontend.pages.standard.description'), $rate, 'word'),
            ]),
        ]);
    }

    public function pricing(): View
    {
        $faqs = $this->solutions->faqs('pricing', 5);

        return view('pages.pricing', [
            'faqs' => $faqs,
            ...$this->page('pricing', ['Pricing' => null], [
                $this->schema->service('Certified translation', 'Signed, certified translation for official use.', (float) $this->content->rate('certified_page_rate'), 'page', url('/certified')),
                $this->schema->service('Standard translation', 'Professional human translation for everyday and business use.', (float) $this->content->rate('standard_word_rate'), 'word', url('/standard')),
                ...$this->faqSchema($faqs),
            ]),
        ]);
    }

    public function about(HomepageService $home): View
    {
        return view('pages.about', [
            'stats' => $this->content->aboutStats($home),
            ...$this->page('about', ['About us' => null], [
                $this->schema->webPage('AboutPage', $this->seo->name('about'), (string) config('frontend.pages.about.description')),
            ]),
        ]);
    }

    public function faq(FaqService $faqs): View
    {
        $published = $faqs->published();

        return view('pages.faq', [
            'groups' => $this->content->faqGroups($published),
            'faqCount' => $published->count(),
            ...$this->page('faq', ['Help' => null, 'FAQ' => null], $this->faqSchema($published)),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', $this->page('contact', ['Contact' => null], [
            $this->schema->webPage('ContactPage', $this->seo->name('contact'), (string) config('frontend.pages.contact.description')),
        ]));
    }

    public function privacy(): View
    {
        return $this->legal('privacy-policy', 'Privacy policy');
    }

    public function refund(): View
    {
        return $this->legal('refund-policy', 'Refund policy');
    }

    public function terms(): View
    {
        return $this->legal('terms', 'Terms of service');
    }

    public function sitemap(): View
    {
        return view('pages.sitemap', [
            'groups' => $this->content->sitemapGroups(),
            ...$this->page('sitemap', ['Sitemap' => null]),
        ]);
    }

    /** A policy page: the team's Content -> Pages version when it has a body, otherwise the built-in text. */
    private function legal(string $slug, string $label): View
    {
        $page = $this->seo->page($slug);

        return view('pages.'.$slug, [
            'legal' => $page !== null && filled($page->body) ? $this->content->legal($page) : null,
            'pageSeo' => $this->seo->meta($slug, page: $page),
            'pageSchemas' => $this->seo->schemas(['Legal' => null, $label => null], [
                $this->schema->webPage('WebPage', $label, (string) config('frontend.pages.'.$slug.'.description')),
            ]),
        ]);
    }

    /**
     * pageSeo + pageSchemas (breadcrumbs first) for a fixed page.
     *
     * @param  array<string, ?string>  $crumbs
     * @param  list<array<string, mixed>>  $schemas
     * @return array{pageSeo: array<string, mixed>, pageSchemas: list<string>}
     */
    private function page(string $slug, array $crumbs, array $schemas = []): array
    {
        return ['pageSeo' => $this->seo->meta($slug), 'pageSchemas' => $this->seo->schemas($crumbs, $schemas)];
    }

    /** @return list<array<string, mixed>> */
    private function faqSchema(Collection $faqs): array
    {
        return $faqs->isNotEmpty() ? [$this->schema->faqPage($faqs)] : [];
    }
}
