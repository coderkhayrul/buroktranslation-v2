<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\ContentIndexRequest;
use App\Http\Requests\Admin\Content\StoreBlogPostRequest;
use App\Http\Requests\Admin\Content\UpdateBlogPostRequest;
use App\Models\BlogPost;
use App\Services\Content\BlogService;
use App\Services\Content\MediaService;
use App\Services\Seo\SchemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function __construct(
        private readonly BlogService $blog,
        private readonly MediaService $media,
        private readonly SchemaService $schema,
    ) {}

    public function index(ContentIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', BlogPost::class);

        return view('admin.blog.index', [
            'posts' => $this->blog->paginatePosts($request->filters()),
            'counts' => $this->blog->counts(),
            'categories' => $this->blog->categories(),
            'filters' => $request->filters(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', BlogPost::class);

        return view('admin.blog.create', [
            'post' => new BlogPost(['status' => ContentStatus::Draft]),
            'categories' => $this->blog->categories(),
            'images' => $this->media->imageOptions(),
        ]);
    }

    public function store(StoreBlogPostRequest $request): RedirectResponse
    {
        $post = $this->blog->createPost($request->postData(), $request->user('admin'));

        return to_route('admin.blog.edit', $post)->with('status', "Post “{$post->title}” added.");
    }

    public function edit(Request $request, BlogPost $post): View
    {
        Gate::forUser($request->user('admin'))->authorize('update', $post);

        return view('admin.blog.edit', [
            'post' => $post,
            'categories' => $this->blog->categories(),
            'images' => $this->media->imageOptions(),
            'schema' => SchemaService::encode($this->schema->article($post), pretty: true),
        ]);
    }

    public function update(UpdateBlogPostRequest $request, BlogPost $post): RedirectResponse
    {
        $this->blog->updatePost($post, $request->postData(), $request->user('admin'));

        return to_route('admin.blog.edit', $post)->with('status', 'Post saved.');
    }

    public function destroy(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('delete', $post);
        $this->blog->deletePost($post, $request->user('admin'));

        return to_route('admin.blog.index')->with('status', 'Post removed.');
    }
}
