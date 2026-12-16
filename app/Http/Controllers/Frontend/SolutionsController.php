<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Content\HomepageService;
use App\Services\Frontend\PageSeoService;
use App\Services\Frontend\SolutionsService;
use App\Services\Seo\SchemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Solutions: by language, by document, by use case and by industry. */
class SolutionsController extends Controller
{
    public function __construct(
        private readonly SolutionsService $solutions,
        private readonly PageSeoService $seo,
        private readonly SchemaService $schema,
    ) {}

    public function languages(): View
    {
        $languages = $this->solutions->languages();

        return view('pages.languages', [
            'languages' => $languages,
            'regions' => $this->solutions->regions($languages),
            'pageSeo' => $this->seo->meta('languages'),
            'pageSchemas' => $this->seo->schemas(['Solutions' => null, 'By language' => null], [
                $this->schema->webPage('CollectionPage', $this->seo->name('languages'), (string) config('frontend.pages.languages.description')),
            ]),
        ]);
    }

    public function documents(): View
    {
        $documents = $this->solutions->documents();

        return view('pages.documents', [
            'documents' => $documents,
            'categories' => $this->solutions->documentCategories($documents),
            'pageSeo' => $this->seo->meta('documents'),
            'pageSchemas' => $this->seo->schemas(['Solutions' => null, 'By document' => null], [
                $this->schema->itemList($this->seo->name('documents'), $documents->map(fn ($doc): array => ['name' => $doc->name, 'url' => route('order', ['service' => $doc->default_service_type?->value ?? 'certified'])])->all()),
            ]),
        ]);
    }

    public function useCases(HomepageService $home): View
    {
        $useCases = $this->solutions->useCases();

        return view('pages.use-cases', [
            'useCases' => $useCases,
            'rating' => $home->rating(),
            'topics' => $this->solutions->useCaseTopics($useCases),
            'pageSeo' => $this->seo->meta('use-cases'),
            'pageSchemas' => $this->seo->schemas(['Solutions' => null, 'By use case' => null], [
                $this->schema->itemList($this->seo->name('use-cases'), $useCases->map(fn (array $case): array => ['name' => $case['title'], 'url' => url('/use-cases#'.$case['slug'])])->all()),
            ]),
        ]);
    }

    public function industries(): View
    {
        $industries = $this->solutions->industries();

        return view('pages.industries', [
            'industries' => $industries,
            'pageSeo' => $this->seo->meta('industries'),
            'pageSchemas' => $this->seo->schemas(['Solutions' => null, 'By industry' => null], [
                $this->schema->itemList($this->seo->name('industries'), $industries->map(fn (array $industry): array => ['name' => $industry['label'], 'url' => url('/industries#'.$industry['slug'])])->all()),
            ]),
        ]);
    }

    /** /use-cases/{slug} and /industries/{slug} (the CMS URLs) open the card or tab on the listing page. */
    public function useCase(string $slug): RedirectResponse
    {
        return redirect()->to(url('/use-cases').'#'.$slug, 301);
    }

    public function industry(string $slug): RedirectResponse
    {
        return redirect()->to(url('/industries').'#'.$slug, 301);
    }
}
