<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\PromoCode;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Admin management of promo codes (checking a code at checkout is PromoCodeService). */
class PromoCodeAdminService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, PromoCode>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return PromoCode::query()
            ->when($filters['q'], function (Builder $query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner->where('code', 'like', mb_strtoupper($like))->orWhere('description', 'like', $like));
            })
            ->when($filters['status'], fn (Builder $query, string $status) => $this->whereState($query, $status))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = ['all' => PromoCode::query()->count()];

        foreach (['active', 'scheduled', 'expired', 'inactive'] as $state) {
            $counts[$state] = $this->whereState(PromoCode::query(), $state)->count();
        }

        return $counts;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, Admin $by): PromoCode
    {
        $promo = PromoCode::query()->create($data);
        $this->activity->log(ActivityCategory::Admin, 'promo_code.created', "Created the promo code {$promo->code}", $promo, [], $by);

        return $promo;
    }

    /** @param array<string, mixed> $data */
    public function update(PromoCode $promo, array $data, Admin $by): PromoCode
    {
        $promo->fill($data);
        $changed = array_keys($promo->getDirty());
        $promo->save();

        if ($changed !== []) {
            $this->activity->log(ActivityCategory::Admin, 'promo_code.updated', "Edited the promo code {$promo->code}", $promo, ['changed' => $changed], $by);
        }

        return $promo;
    }

    public function delete(PromoCode $promo, Admin $by): void
    {
        $promo->delete();
        $this->activity->log(ActivityCategory::Admin, 'promo_code.deleted', "Deleted the promo code {$promo->code}", null, ['code' => $promo->code], $by);
    }

    /** Same rules as PromoCode::state(), as a query. */
    private function whereState(Builder $query, string $state): Builder
    {
        $now = now();
        $usable = fn (Builder $q) => $q->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(fn (Builder $q) => $q->whereNull('max_redemptions')->orWhereColumn('redemptions_count', '<', 'max_redemptions'));

        return match ($state) {
            'active' => $usable($query)->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now)),
            'scheduled' => $usable($query)->where('starts_at', '>', $now),
            'expired' => $query->where('is_active', true)->where(fn (Builder $q) => $q->where('expires_at', '<=', $now)->orWhereColumn('redemptions_count', '>=', 'max_redemptions')),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }
}
