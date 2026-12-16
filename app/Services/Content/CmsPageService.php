<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use App\Models\Admin;
use App\Models\CmsPage;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Seo\SitemapService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Pages, use cases and industries. Bodies are sanitized on every save. */
class CmsPageService
{
    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly HtmlSanitizer $sanitizer,
        private readonly SitemapService $sitemap,
    ) {}

    /** @param array{q: ?string, type: string, status: ?string} $filters */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return CmsPage::query()
            ->with('updatedBy:id,name')
            ->where('type', $filters['type'])
            ->when(in_array($filters['status'], ['draft', 'published'], true), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('title', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> count per type */
    public function counts(): array
    {
        $counts = CmsPage::query()->toBase()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return collect(CmsPageType::cases())->mapWithKeys(fn (CmsPageType $t): array => [$t->value => (int) ($counts[$t->value] ?? 0)])->all();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, Admin $by): CmsPage
    {
        $page = new CmsPage($this->prepare($data));
        $page->forceFill(['updated_by_admin_id' => $by->id])->save();

        $this->sitemap->flush();
        $this->activity->admin('cms_page.created', "Added the {$page->type->label()} “{$page->title}”", $page, ['slug' => $page->slug], $by);

        return $page;
    }

    /** @param array<string, mixed> $data */
    public function update(CmsPage $page, array $data, Admin $by): CmsPage
    {
        $page->fill($this->prepare($data, $page));
        $changed = array_keys($page->getDirty());

        if ($changed !== []) {
            $page->forceFill(['updated_by_admin_id' => $by->id])->save();
            $this->sitemap->flush();
            $this->activity->admin('cms_page.updated', "Edited the {$page->type->label()} “{$page->title}”", $page, ['changed' => $changed], $by);
        }

        return $page;
    }

    public function delete(CmsPage $page, Admin $by): void
    {
        $page->delete();
        $this->sitemap->flush();
        $this->activity->admin('cms_page.deleted', "Removed the {$page->type->label()} “{$page->title}”", null, ['type' => $page->type->value, 'slug' => $page->slug], $by);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data, ?CmsPage $page = null): array
    {
        $data['body'] = $this->sanitizer->clean($data['body'] ?? null) ?: null;

        // First publish stamps the date unless one was chosen.
        if (($data['status'] ?? null) === ContentStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = $page?->published_at ?? now();
        }

        return $data;
    }
}
