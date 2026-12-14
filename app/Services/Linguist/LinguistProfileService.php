<?php

declare(strict_types=1);

namespace App\Services\Linguist;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Enums\PayoutMethod;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Services\ActivityLog\ActivityLogService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Linguist profiles: language pairs, specializations, capacity, rates, NDA, availability and payout method.
 * Admins edit everything; linguists edit their own pairs, capacity, availability and payout method.
 */
class LinguistProfileService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string, language: ?int, available: ?bool}  $filters
     * @return LengthAwarePaginator<int, Linguist>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Linguist::query()
            ->with(['languagePairs.source:id,name_en', 'languagePairs.target:id,name_en'])
            ->withCount(['assignments as active_assignments_count' => fn (Builder $q) => $q->whereIn('status', AssignmentStatus::activeValues())])
            ->when($filters['q'], function (Builder $query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when(LinguistStatus::tryFrom((string) $filters['status']), fn (Builder $query, LinguistStatus $s) => $query->where('status', $s->value))
            ->when($filters['language'], fn (Builder $query, int $language) => $query->whereHas('languagePairs', fn (Builder $p) => $p->where('source_language_id', $language)->orWhere('target_language_id', $language)))
            ->when($filters['available'] !== null, fn (Builder $query) => $query->where('is_available', $filters['available']))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = Linguist::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    /** @param array<string, mixed> $data validated (see UpdateLinguistRequest::profileData) */
    public function adminUpdate(Linguist $linguist, array $data, Admin $by): Linguist
    {
        return DB::transaction(function () use ($linguist, $data, $by): Linguist {
            $pairs = $data['pairs'];
            unset($data['pairs']);

            $linguist->fill(array_intersect_key($data, array_flip(['first_name', 'last_name', 'phone', 'country', 'specializations', 'weekly_capacity_pages', 'is_available'])));
            $linguist->forceFill([
                'page_rate_micros' => $data['page_rate_micros'],
                'word_rate_micros' => $data['word_rate_micros'],
                // Keep the original date while the box stays ticked.
                'nda_signed_at' => $data['nda_signed'] ? ($linguist->nda_signed_at ?? now()) : null,
            ]);
            $changed = array_keys($linguist->getDirty());
            $linguist->save();

            if ($this->syncPairs($linguist, $pairs)) {
                $changed[] = 'language_pairs';
            }

            if ($changed !== []) {
                $this->activity->admin('linguist.updated', "{$by->name} edited linguist {$linguist->fullName()}", $linguist, ['changed' => $changed], $by);
            }

            return $linguist;
        });
    }

    /** @param array{pairs: list<array{source_language_id: int, target_language_id: int}>, weekly_capacity_pages: int, phone: ?string} $data */
    public function selfUpdate(Linguist $linguist, array $data): Linguist
    {
        return DB::transaction(function () use ($linguist, $data): Linguist {
            $linguist->fill(['weekly_capacity_pages' => $data['weekly_capacity_pages'], 'phone' => $data['phone']]);
            $changed = array_keys($linguist->getDirty());
            $linguist->save();

            if ($this->syncPairs($linguist, $data['pairs'])) {
                $changed[] = 'language_pairs';
            }

            if ($changed !== []) {
                $this->activity->admin('linguist.profile_updated', "{$linguist->fullName()} updated their profile", $linguist, ['changed' => $changed], $linguist);
            }

            return $linguist;
        });
    }

    public function setAvailability(Linguist $linguist, bool $available): Linguist
    {
        $linguist->forceFill(['is_available' => $available])->save();

        return $linguist;
    }

    /** @param array<string, string|null> $details only the fields for $method (validated) */
    public function updatePayoutMethod(Linguist $linguist, PayoutMethod $method, array $details): Linguist
    {
        $linguist->forceFill(['payout_method' => $method, 'payout_details' => array_filter($details, fn ($v): bool => $v !== null && $v !== '')])->save();
        $this->activity->security('linguist.payout_method_changed', "{$linguist->fullName()} changed their payout method to {$method->label()}", $linguist, ['method' => $method->value], $linguist);

        return $linguist;
    }

    /**
     * Replace the linguist's language pairs. Returns true when anything changed.
     *
     * @param  list<array{source_language_id: int|string, target_language_id: int|string}>  $pairs
     */
    public function syncPairs(Linguist $linguist, array $pairs): bool
    {
        $wanted = collect($pairs)
            ->map(fn (array $p): string => (int) $p['source_language_id'].'-'.(int) $p['target_language_id'])
            ->unique()
            ->values();
        $current = $linguist->languagePairs()->get()->keyBy(fn ($p): string => $p->source_language_id.'-'.$p->target_language_id);

        $remove = $current->keys()->diff($wanted);
        $add = $wanted->diff($current->keys());

        if ($remove->isNotEmpty()) {
            // Eloquent's only() matches model ids, not these "source-target" keys, so map the keys to ids.
            $linguist->languagePairs()->whereKey($remove->map(fn (string $key): int => $current[$key]->getKey())->all())->delete();
        }

        foreach ($add as $key) {
            [$source, $target] = array_map('intval', explode('-', $key));
            $linguist->languagePairs()->create(['source_language_id' => $source, 'target_language_id' => $target]);
        }

        $linguist->unsetRelation('languagePairs');

        return $remove->isNotEmpty() || $add->isNotEmpty();
    }

    /**
     * Pages due this week (Monday to Sunday, display time zone) on assignments that are not declined or cancelled.
     *
     * @return array{used: int, capacity: int, percent: int}
     */
    public function weeklyLoad(Linguist $linguist): array
    {
        $tz = (string) config('app.display_timezone', 'UTC');
        $start = CarbonImmutable::now($tz)->startOfWeek()->utc();
        $end = CarbonImmutable::now($tz)->endOfWeek()->utc();

        $used = Assignment::query()
            ->where('linguist_id', $linguist->id)
            ->whereNotIn('status', [AssignmentStatus::Declined->value, AssignmentStatus::Cancelled->value])
            ->whereBetween('due_at', [$start, $end])
            ->get(['unit', 'units'])
            ->sum(fn (Assignment $a): int => $a->pageEquivalent());

        $capacity = $linguist->weekly_capacity_pages;

        return ['used' => (int) $used, 'capacity' => $capacity, 'percent' => $capacity > 0 ? (int) min(100, round($used / $capacity * 100)) : 0];
    }
}
