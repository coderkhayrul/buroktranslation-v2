<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\CatalogIndexRequest;
use App\Http\Requests\Admin\Catalog\StoreLanguageRequest;
use App\Http\Requests\Admin\Catalog\UpdateLanguageRequest;
use App\Models\Language;
use App\Services\Catalog\LanguageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LanguageController extends Controller
{
    public function __construct(private readonly LanguageService $languages) {}

    public function index(CatalogIndexRequest $request): View
    {
        Gate::authorize('viewAny', Language::class);

        return view('admin.languages.index', [
            'languages' => $this->languages->paginate($request->filters()),
            'counts' => $this->languages->counts(),
            'filters' => $request->filters(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Language::class);

        return view('admin.languages.create', ['language' => new Language(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(StoreLanguageRequest $request): RedirectResponse
    {
        $language = $this->languages->create($request->languageData(), $request->user('admin'));

        return to_route('admin.languages.index')->with('status', "{$language->name_en} added.");
    }

    public function edit(Language $language): View
    {
        Gate::authorize('update', $language);

        return view('admin.languages.edit', ['language' => $language]);
    }

    public function update(UpdateLanguageRequest $request, Language $language): RedirectResponse
    {
        $this->languages->update($language, $request->languageData(), $request->user('admin'));

        return to_route('admin.languages.index')->with('status', "{$language->name_en} saved.");
    }

    public function destroy(Request $request, Language $language): RedirectResponse
    {
        Gate::authorize('delete', $language);
        $this->languages->delete($language, $request->user('admin'));

        return to_route('admin.languages.index')->with('status', "{$language->name_en} removed.");
    }
}
