<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\ContentIndexRequest;
use App\Http\Requests\Admin\Content\StoreCmsPageRequest;
use App\Http\Requests\Admin\Content\UpdateCmsPageRequest;
use App\Models\CmsPage;
use App\Services\Content\CmsPageService;
use App\Services\Content\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Pages, use cases and industries share one controller; ?type= picks the list. */
class CmsPageController extends Controller
{
    public function __construct(private readonly CmsPageService $pages, private readonly MediaService $media) {}

    public function index(ContentIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', CmsPage::class);
        $filters = $request->filters();

        return view('admin.pages.index', [
            'pages' => $this->pages->paginate($filters),
            'counts' => $this->pages->counts(),
            'filters' => $filters,
            'type' => CmsPageType::from($filters['type']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', CmsPage::class);
        $type = CmsPageType::tryFrom((string) $request->query('type')) ?? CmsPageType::Page;

        return view('admin.pages.create', [
            'page' => new CmsPage(['type' => $type, 'status' => ContentStatus::Draft]),
            'images' => $this->media->imageOptions(),
        ]);
    }

    public function store(StoreCmsPageRequest $request): RedirectResponse
    {
        $page = $this->pages->create($request->pageData(), $request->user('admin'));

        return to_route('admin.pages.edit', $page)->with('status', "{$page->type->label()} “{$page->title}” added.");
    }

    public function edit(Request $request, CmsPage $page): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $page);
        $page->load(['featuredMedia', 'ogImage', 'updatedBy:id,name']);

        return view('admin.pages.edit', ['page' => $page, 'images' => $this->media->imageOptions()]);
    }

    public function update(UpdateCmsPageRequest $request, CmsPage $page): RedirectResponse
    {
        $this->pages->update($page, $request->pageData(), $request->user('admin'));

        return to_route('admin.pages.edit', $page)->with('status', "{$page->type->label()} saved.");
    }

    public function destroy(Request $request, CmsPage $page): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $page);
        $this->pages->delete($page, $request->user('admin'));

        return to_route('admin.pages.index', ['type' => $page->type->value])->with('status', "{$page->type->label()} removed.");
    }
}
