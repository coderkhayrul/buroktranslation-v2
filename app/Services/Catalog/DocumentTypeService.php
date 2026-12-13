<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\DocumentType;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DocumentTypeService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string, category: ?string}  $filters
     * @return LengthAwarePaginator<int, DocumentType>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return DocumentType::query()
            ->when($filters['q'], function ($query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('slug', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when($filters['category'], fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($filters['status'] === 'featured', fn ($query) => $query->where('is_featured', true))
            ->orderBy('category')
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> count per category value, plus "all" */
    public function countsByCategory(): array
    {
        $counts = DocumentType::query()->toBase()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, Admin $by): DocumentType
    {
        $type = DocumentType::query()->create($data);
        $this->activity->log(ActivityCategory::Admin, 'document_type.created', "Added the document type {$type->name}", $type, ['slug' => $type->slug], $by);

        return $type;
    }

    /** @param array<string, mixed> $data */
    public function update(DocumentType $type, array $data, Admin $by): DocumentType
    {
        $type->fill($data);
        $changed = array_keys($type->getDirty());
        $type->save();

        if ($changed !== []) {
            $this->activity->log(ActivityCategory::Admin, 'document_type.updated', "Edited the document type {$type->name}", $type, ['changed' => $changed], $by);
        }

        return $type;
    }

    public function delete(DocumentType $type, Admin $by): void
    {
        $type->delete();
        $this->activity->log(ActivityCategory::Admin, 'document_type.deleted', "Removed the document type {$type->name}", null, ['slug' => $type->slug], $by);
    }
}
