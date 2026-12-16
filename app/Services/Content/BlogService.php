<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\ContentStatus;
use App\Models\Admin;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Seo\SitemapService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Blog categories and posts. Post bodies are sanitized on every save. */
class BlogService
{
    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly HtmlSanitizer $sanitizer,
        private readonly SitemapService $sitemap,
    ) {}

    /** @param array{q: ?string, status: ?string, category: ?int} $filters */
    public function paginatePosts(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return BlogPost::query()
            ->with(['category:id,name', 'author:id,name'])
            ->when(in_array($filters['status'], ['draft', 'published'], true), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['category'], fn (Builder $q, int $id) => $q->where('blog_category_id', $id))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('title', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->orderByRaw('published_at is null desc')
            ->latest('published_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array{all: int, draft: int, published: int} */
    public function counts(): array
    {
        $row = BlogPost::query()->toBase()->selectRaw('count(*) as total, sum(case when status = ? then 1 else 0 end) as published', [ContentStatus::Published->value])->first();

        return ['all' => (int) $row->total, 'published' => (int) $row->published, 'draft' => (int) $row->total - (int) $row->published];
    }

    /** @return Collection<int, BlogCategory> */
    public function categories(): Collection
    {
        return BlogCategory::query()->withCount('posts')->ordered()->get();
    }

    /** @param array<string, mixed> $data */
    public function createPost(array $data, Admin $by): BlogPost
    {
        $post = new BlogPost($this->prepare($data));
        $post->forceFill(['author_admin_id' => $by->id])->save();

        $this->sitemap->flush();
        $this->activity->admin('blog_post.created', "Added the blog post “{$post->title}”", $post, ['slug' => $post->slug], $by);

        return $post;
    }

    /** @param array<string, mixed> $data */
    public function updatePost(BlogPost $post, array $data, Admin $by): BlogPost
    {
        $post->fill($this->prepare($data, $post));
        $changed = array_keys($post->getDirty());

        if ($changed !== []) {
            $post->save();
            $this->sitemap->flush();
            $this->activity->admin('blog_post.updated', "Edited the blog post “{$post->title}”", $post, ['changed' => $changed], $by);
        }

        return $post;
    }

    public function deletePost(BlogPost $post, Admin $by): void
    {
        $post->delete();
        $this->sitemap->flush();
        $this->activity->admin('blog_post.deleted', "Removed the blog post “{$post->title}”", null, ['slug' => $post->slug], $by);
    }

    /** @param array<string, mixed> $data */
    public function saveCategory(?BlogCategory $category, array $data, Admin $by): BlogCategory
    {
        $category ??= new BlogCategory;
        $isNew = ! $category->exists;
        $category->fill($data)->save();

        $this->activity->admin($isNew ? 'blog_category.created' : 'blog_category.updated', ($isNew ? 'Added' : 'Edited')." the blog category {$category->name}", $category, [], $by);

        return $category;
    }

    /** Its posts stay, without a category. */
    public function deleteCategory(BlogCategory $category, Admin $by): void
    {
        $category->delete();
        $this->activity->admin('blog_category.deleted', "Removed the blog category {$category->name}", null, ['slug' => $category->slug], $by);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data, ?BlogPost $post = null): array
    {
        $data['body'] = $this->sanitizer->clean($data['body'] ?? null) ?: null;

        if (($data['status'] ?? null) === ContentStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = $post?->published_at ?? now();
        }

        return $data;
    }
}
