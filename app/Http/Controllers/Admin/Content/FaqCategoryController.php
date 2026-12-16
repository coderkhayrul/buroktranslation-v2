<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\StoreFaqCategoryRequest;
use App\Http\Requests\Admin\Content\UpdateFaqCategoryRequest;
use App\Models\FaqCategory;
use App\Services\Content\FaqService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaqCategoryController extends Controller
{
    public function __construct(private readonly FaqService $faqs) {}

    public function index(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', FaqCategory::class);

        return view('admin.faqs.categories', ['categories' => $this->faqs->categories(), 'category' => new FaqCategory]);
    }

    public function store(StoreFaqCategoryRequest $request): RedirectResponse
    {
        $category = $this->faqs->saveCategory(null, $request->categoryData(), $request->user('admin'));

        return to_route('admin.faq-categories.index')->with('status', "{$category->name} added.");
    }

    public function edit(Request $request, FaqCategory $faqCategory): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $faqCategory);

        return view('admin.faqs.categories', ['categories' => $this->faqs->categories(), 'category' => $faqCategory]);
    }

    public function update(UpdateFaqCategoryRequest $request, FaqCategory $faqCategory): RedirectResponse
    {
        $this->faqs->saveCategory($faqCategory, $request->categoryData(), $request->user('admin'));

        return to_route('admin.faq-categories.index')->with('status', "{$faqCategory->name} saved.");
    }

    public function destroy(Request $request, FaqCategory $faqCategory): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $faqCategory);
        $this->faqs->deleteCategory($faqCategory, $request->user('admin'));

        return to_route('admin.faq-categories.index')->with('status', "{$faqCategory->name} removed.");
    }
}
