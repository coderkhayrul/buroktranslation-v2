<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\StoreBlogCategoryRequest;
use App\Http\Requests\Admin\Content\UpdateBlogCategoryRequest;
use App\Models\BlogCategory;
use App\Services\Content\BlogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BlogCategoryController extends Controller
{
    public function __construct(private readonly BlogService $blog) {}

    public function index(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', BlogCategory::class);

        return view('admin.blog.categories', ['categories' => $this->blog->categories(), 'category' => new BlogCategory]);
    }

    public function store(StoreBlogCategoryRequest $request): RedirectResponse
    {
        $category = $this->blog->saveCategory(null, $request->categoryData(), $request->user('admin'));

        return to_route('admin.blog-categories.index')->with('status', "{$category->name} added.");
    }

    public function edit(Request $request, BlogCategory $category): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $category);

        return view('admin.blog.categories', ['categories' => $this->blog->categories(), 'category' => $category]);
    }

    public function update(UpdateBlogCategoryRequest $request, BlogCategory $category): RedirectResponse
    {
        $this->blog->saveCategory($category, $request->categoryData(), $request->user('admin'));

        return to_route('admin.blog-categories.index')->with('status', "{$category->name} saved.");
    }

    public function destroy(Request $request, BlogCategory $category): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $category);
        $this->blog->deleteCategory($category, $request->user('admin'));

        return to_route('admin.blog-categories.index')->with('status', "{$category->name} removed.");
    }
}
