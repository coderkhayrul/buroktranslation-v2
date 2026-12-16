<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\ContentIndexRequest;
use App\Http\Requests\Admin\Content\StoreFaqRequest;
use App\Http\Requests\Admin\Content\UpdateFaqRequest;
use App\Models\Faq;
use App\Services\Content\FaqService;
use App\Services\Seo\SchemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private readonly FaqService $faqs, private readonly SchemaService $schema) {}

    public function index(ContentIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Faq::class);

        return view('admin.faqs.index', [
            'faqs' => $this->faqs->paginate($request->filters()),
            'counts' => $this->faqs->counts(),
            'categories' => $this->faqs->categories(),
            'filters' => $request->filters(),
            'schema' => SchemaService::encode($this->schema->faqPage($this->faqs->published(homepage: true)), pretty: true),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', Faq::class);

        return view('admin.faqs.create', ['faq' => new Faq, 'categories' => $this->faqs->categories()]);
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $this->faqs->save(null, $request->faqData(), $request->user('admin'));

        return to_route('admin.faqs.index')->with('status', 'Question added.');
    }

    public function edit(Request $request, Faq $faq): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $faq);

        return view('admin.faqs.edit', ['faq' => $faq, 'categories' => $this->faqs->categories()]);
    }

    public function update(UpdateFaqRequest $request, Faq $faq): RedirectResponse
    {
        $this->faqs->save($faq, $request->faqData(), $request->user('admin'));

        return to_route('admin.faqs.index')->with('status', 'Question saved.');
    }

    public function destroy(Request $request, Faq $faq): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $faq);
        $this->faqs->delete($faq, $request->user('admin'));

        return to_route('admin.faqs.index')->with('status', 'Question removed.');
    }
}
