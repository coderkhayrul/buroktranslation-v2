<?php

declare(strict_types=1);

namespace App\Services\ActivityLog;

use App\Enums\ActivityCategory;
use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Read side of the activity log for the admin screen.
 */
class ActivityLogQueryService
{
    /**
     * @param  array{category: ActivityCategory|null, q: string|null, from: string|null, to: string|null}  $filters
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->when($filters['category'], fn (Builder $q, ActivityCategory $c) => $q->where('category', $c->value))
            ->with('causer')
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Counts per category for the filter tabs (all filters except the category itself).
     *
     * @param  array{category: ActivityCategory|null, q: string|null, from: string|null, to: string|null}  $filters
     * @return array<string, int>
     */
    public function countsByCategory(array $filters): array
    {
        $counts = $this->filtered($filters)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($n): int => (int) $n)
            ->all();

        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * @param  array{category: ActivityCategory|null, q: string|null, from: string|null, to: string|null}  $filters
     * @return Builder<ActivityLog>
     */
    private function filtered(array $filters): Builder
    {
        $tz = config('app.display_timezone', config('app.timezone'));

        return ActivityLog::query()
            ->when($filters['q'], fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('event', 'like', '%'.$term.'%')
                ->orWhere('description', 'like', '%'.$term.'%')
                ->orWhere('ip_address', $term)))
            ->when($filters['from'], fn (Builder $q, string $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $q, string $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()));
    }
}
