<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Admin;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** FAQ categories and questions. Answers keep inline formatting, lists and links only. */
class FaqService
{
    public function __construct(private readonly ActivityLogService $activity, private readonly HtmlSanitizer $sanitizer) {}

    /** @param array{q: ?string, status: ?string, category: ?int} $filters */
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        return Faq::query()
            ->with('category:id,name')
            ->when($filters['status'] === 'homepage', fn (Builder $q) => $q->homepage())
            ->when($filters['status'] === 'hidden', fn (Builder $q) => $q->where('is_published', false))
            ->when($filters['status'] === 'published', fn (Builder $q) => $q->published())
            ->when($filters['category'], fn (Builder $q, int $id) => $q->where('faq_category_id', $id))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('question', 'like', $like)->orWhere('answer', 'like', $like));
            })
            ->orderBy('faq_category_id')
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array{all: int, published: int, homepage: int, hidden: int} */
    public function counts(): array
    {
        $row = Faq::query()->toBase()->selectRaw('count(*) as total, sum(case when is_published = 1 then 1 else 0 end) as published, sum(case when is_published = 1 and show_on_homepage = 1 then 1 else 0 end) as homepage')->first();

        return ['all' => (int) $row->total, 'published' => (int) $row->published, 'homepage' => (int) $row->homepage, 'hidden' => (int) $row->total - (int) $row->published];
    }

    /** @return Collection<int, FaqCategory> */
    public function categories(): Collection
    {
        return FaqCategory::query()->withCount('faqs')->ordered()->get();
    }

    /** Published FAQs, for the FAQ page or (homepage) the homepage section. @return Collection<int, Faq> */
    public function published(bool $homepage = false): Collection
    {
        return Faq::query()->with('category:id,name,slug')
            ->when($homepage, fn (Builder $q) => $q->homepage(), fn (Builder $q) => $q->published())
            ->ordered()
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function save(?Faq $faq, array $data, Admin $by): Faq
    {
        $faq ??= new Faq;
        $isNew = ! $faq->exists;
        $data['answer'] = $this->sanitizer->clean($data['answer'] ?? '', HtmlSanitizer::BASIC);
        $faq->fill($data);
        $changed = array_keys($faq->getDirty());
        $faq->save();

        if ($isNew || $changed !== []) {
            $this->activity->admin($isNew ? 'faq.created' : 'faq.updated', ($isNew ? 'Added' : 'Edited').' the FAQ “'.mb_strimwidth($faq->question, 0, 80, '…').'”', $faq, $isNew ? [] : ['changed' => $changed], $by);
        }

        return $faq;
    }

    public function delete(Faq $faq, Admin $by): void
    {
        $faq->delete();
        $this->activity->admin('faq.deleted', 'Removed the FAQ “'.mb_strimwidth($faq->question, 0, 80, '…').'”', null, [], $by);
    }

    /** @param array<string, mixed> $data */
    public function saveCategory(?FaqCategory $category, array $data, Admin $by): FaqCategory
    {
        $category ??= new FaqCategory;
        $isNew = ! $category->exists;
        $category->fill($data)->save();

        $this->activity->admin($isNew ? 'faq_category.created' : 'faq_category.updated', ($isNew ? 'Added' : 'Edited')." the FAQ category {$category->name}", $category, [], $by);

        return $category;
    }

    /** Its questions stay, without a category. */
    public function deleteCategory(FaqCategory $category, Admin $by): void
    {
        $category->delete();
        $this->activity->admin('faq_category.deleted', "Removed the FAQ category {$category->name}", null, ['slug' => $category->slug], $by);
    }
}
