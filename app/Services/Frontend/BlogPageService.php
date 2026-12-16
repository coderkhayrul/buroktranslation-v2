<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The public blog: the listing (optionally one category), a post with its neighbours and related posts. */
class BlogPageService
{
    private const RELATIONS = ['category:id,name,slug', 'author:id,name', 'featuredMedia', 'ogImage'];

    /** @return Collection<int, BlogCategory> categories with at least one published post */
    public function categories(): Collection
    {
        return BlogCategory::query()->ordered()->whereHas('posts', fn (Builder $q) => $q->published())->get(['id', 'name', 'slug']);
    }

    /** The newest published post, shown as the editor's pick on the first page. */
    public function featured(?BlogCategory $category = null): ?BlogPost
    {
        return $this->published($category)->first();
    }

    /** blog.js pages through these 6 at a time; the server pages only past $perPage. */
    public function paginate(?BlogCategory $category = null, ?int $exceptId = null, int $perPage = 48): LengthAwarePaginator
    {
        return $this->published($category)
            ->when($exceptId !== null, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->paginate($perPage)->withQueryString();
    }

    /** A published post by slug, or 404. */
    public function find(string $slug): BlogPost
    {
        return BlogPost::query()->published()->with(self::RELATIONS)->where('slug', $slug)->firstOrFail();
    }

    /** The posts published just before and after this one. @return array{previous: ?BlogPost, next: ?BlogPost} */
    public function neighbours(BlogPost $post): array
    {
        $base = fn (): Builder => BlogPost::query()->published()->whereKeyNot($post->id)->select(['id', 'title', 'slug', 'published_at']);

        return [
            'previous' => $base()->where('published_at', '<=', $post->published_at)->latest('published_at')->latest('id')->first(),
            'next' => $base()->where('published_at', '>', $post->published_at)->oldest('published_at')->oldest('id')->first(),
        ];
    }

    /** Up to three other posts, same category first. @return Collection<int, BlogPost> */
    public function related(BlogPost $post, int $limit = 3): Collection
    {
        $related = $this->published()->whereKeyNot($post->id)->where('blog_category_id', $post->blog_category_id)->limit($limit)->get();

        if ($related->count() < $limit) {
            $related = $related->concat($this->published()->whereKeyNot($post->id)->whereNotIn('id', $related->modelKeys())->limit($limit - $related->count())->get());
        }

        return $related;
    }

    /** @return Collection<int, BlogPost> the newest posts for the "Popular guides" list */
    public function latest(int $limit = 3, ?int $exceptId = null): Collection
    {
        return $this->published()->when($exceptId !== null, fn (Builder $q) => $q->whereKeyNot($exceptId))->limit($limit)->get(['id', 'title', 'slug', 'published_at']);
    }

    /**
     * The post body with an id on every <h2>, so blog.js can build the "In this article" list.
     * The body was sanitized when it was saved; the ids are generated slugs.
     */
    public function bodyWithAnchors(BlogPost $post): string
    {
        $used = [];

        return (string) preg_replace_callback('/<h2\b([^>]*)>(.*?)<\/h2>/is', function (array $m) use (&$used): string {
            if (preg_match('/\bid\s*=/i', $m[1]) === 1) {
                return $m[0];
            }

            $id = Str::slug(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'section';
            $id = isset($used[$id]) ? $id.'-'.(++$used[$id]) : $id;
            $used[$id] ??= 1;

            return '<h2'.$m[1].' id="'.e($id).'">'.$m[2].'</h2>';
        }, (string) $post->body);
    }

    /** @return Builder<BlogPost> */
    private function published(?BlogCategory $category = null): Builder
    {
        return BlogPost::query()->published()->with(self::RELATIONS)
            ->when($category !== null, fn (Builder $q) => $q->where('blog_category_id', $category->id))
            ->latest('published_at')->latest('id');
    }
}
