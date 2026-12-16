<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\BlogPageService;
use App\Services\Frontend\PageSeoService;
use App\Services\Seo\SchemaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The blog listing and articles. */
class BlogController extends Controller
{
    public function __construct(
        private readonly BlogPageService $blog,
        private readonly PageSeoService $seo,
        private readonly SchemaService $schema,
    ) {}

    public function index(Request $request): View
    {
        $featured = $request->integer('page', 1) <= 1 ? $this->blog->featured() : null;
        $posts = $this->blog->paginate(null, $featured?->id);

        return view('pages.blog', [
            'featured' => $featured,
            'posts' => $posts,
            'categories' => $this->blog->categories(),
            'pageSeo' => $this->seo->meta('blog', array_filter([
                'prev' => $posts->previousPageUrl(),
                'next' => $posts->nextPageUrl(),
                'canonical' => $posts->currentPage() > 1 ? $posts->url($posts->currentPage()) : url('/blog'),
            ])),
            'pageSchemas' => $this->seo->schemas(['Blog' => null], [
                $this->schema->blog($this->seo->name('blog'), (string) config('frontend.pages.blog.description'), collect([$featured])->filter()->concat($posts->items())),
            ]),
        ]);
    }

    public function show(string $slug): View
    {
        $post = $this->blog->find($slug);

        return view('pages.blog-detail', [
            'post' => $post,
            'body' => $this->blog->bodyWithAnchors($post),
            ...$this->blog->neighbours($post),
            'related' => $this->blog->related($post),
            'popular' => $this->blog->latest(3, $post->id),
            'pageSeo' => [
                ...$post->seoMeta(),
                'title' => $this->seo->withSiteName($post->seoTitle()),
                'og_type' => 'article',
                'published_time' => $post->published_at?->toAtomString(),
                'modified_time' => $post->updated_at?->toAtomString(),
                'section' => $post->category?->name,
            ],
            'pageSchemas' => $this->seo->schemas(['Blog' => url('/blog'), $post->title => null], [$this->schema->article($post)]),
        ]);
    }
}
