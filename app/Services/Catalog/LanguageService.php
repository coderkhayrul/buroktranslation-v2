<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\Language;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LanguageService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Language>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Language::query()
            ->when($filters['q'], function ($query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('name_en', 'like', $like)->orWhere('name_native', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($filters['status'] === 'popular', fn ($query) => $query->where('is_popular', true))
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array{all: int, active: int, inactive: int, popular: int} */
    public function counts(): array
    {
        $row = Language::query()->toBase()
            ->selectRaw('count(*) as total, sum(is_active = 1) as active, sum(is_popular = 1) as popular')
            ->first();

        return [
            'all' => (int) $row->total,
            'active' => (int) $row->active,
            'inactive' => (int) $row->total - (int) $row->active,
            'popular' => (int) $row->popular,
        ];
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, Admin $by): Language
    {
        $language = Language::query()->create($data);
        $this->activity->log(ActivityCategory::Admin, 'language.created', "Added the language {$language->name_en}", $language, ['code' => $language->code], $by);

        return $language;
    }

    /** @param array<string, mixed> $data */
    public function update(Language $language, array $data, Admin $by): Language
    {
        $language->fill($data);
        $changed = array_keys($language->getDirty());
        $language->save();

        if ($changed !== []) {
            $this->activity->log(ActivityCategory::Admin, 'language.updated', "Edited the language {$language->name_en}", $language, ['changed' => $changed], $by);
        }

        return $language;
    }

    public function delete(Language $language, Admin $by): void
    {
        $language->delete();
        $this->activity->log(ActivityCategory::Admin, 'language.deleted', "Removed the language {$language->name_en}", null, ['code' => $language->code], $by);
    }
}
