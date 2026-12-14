<?php

declare(strict_types=1);

namespace App\Services\Linguist;

use App\Enums\AssignmentStatus;
use App\Enums\PayoutStatus;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\LinguistPayout;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Pricing\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Payouts are recorded, not sent: an admin groups completed, unpaid assignments into a payout,
 * sends the money outside the app, then marks it paid with the transfer reference.
 */
class LinguistPayoutService
{
    public function __construct(private readonly ActivityLogService $activity) {}

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, LinguistPayout>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return LinguistPayout::query()
            ->with('linguist:id,first_name,last_name,email')
            ->withCount('assignments')
            ->when($filters['q'], function (Builder $query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner->where('reference', $q)
                    ->orWhereHas('linguist', fn (Builder $l) => $l->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->when(PayoutStatus::tryFrom((string) $filters['status']), fn (Builder $query, PayoutStatus $s) => $query->where('status', $s->value))
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = LinguistPayout::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    /**
     * Linguists with completed work not yet on a payout, and how much.
     *
     * @return \Illuminate\Support\Collection<int, object{linguist_id: int, jobs: int, total_cents: int}>
     */
    public function owed(): \Illuminate\Support\Collection
    {
        return Assignment::query()->toBase()
            ->where('status', AssignmentStatus::Completed->value)
            ->whereNull('payout_id')
            ->selectRaw('linguist_id, count(*) as jobs, sum(payout_cents) as total_cents')
            ->groupBy('linguist_id')
            ->get();
    }

    /** @return Collection<int, Assignment> */
    public function unpaidAssignments(Linguist $linguist): Collection
    {
        return Assignment::query()
            ->where('linguist_id', $linguist->id)
            ->where('status', AssignmentStatus::Completed->value)
            ->whereNull('payout_id')
            ->with(['order:id,number', 'source:id,name_en', 'target:id,name_en'])
            ->orderBy('completed_at')
            ->get();
    }

    /** A linguist's own payouts, newest first (linguist portal). */
    public function forLinguist(Linguist $linguist, int $perPage = 10): LengthAwarePaginator
    {
        return LinguistPayout::query()
            ->where('linguist_id', $linguist->id)
            ->where('status', '!=', PayoutStatus::Cancelled->value)
            ->withCount('assignments')
            ->latest()
            ->latest('id')
            ->paginate($perPage, pageName: 'payouts')
            ->withQueryString();
    }

    /**
     * The linguist's completed jobs with their payout state (pending / paid).
     *
     * @return LengthAwarePaginator<int, Assignment>
     */
    public function ledger(Linguist $linguist, int $perPage = 20): LengthAwarePaginator
    {
        return Assignment::query()
            ->where('linguist_id', $linguist->id)
            ->where('status', AssignmentStatus::Completed->value)
            ->with(['order:id,number', 'source:id,name_en', 'target:id,name_en', 'payout:id,reference,status,paid_at'])
            ->latest('completed_at')
            ->paginate($perPage, pageName: 'jobs')
            ->withQueryString();
    }

    /**
     * @param  list<int>  $assignmentIds
     *
     * @throws ValidationException
     */
    public function create(Linguist $linguist, array $assignmentIds, ?string $note, Admin $by): LinguistPayout
    {
        return DB::transaction(function () use ($linguist, $assignmentIds, $note, $by): LinguistPayout {
            $assignments = Assignment::query()
                ->whereKey($assignmentIds)
                ->where('linguist_id', $linguist->id)
                ->where('status', AssignmentStatus::Completed->value)
                ->whereNull('payout_id')
                ->lockForUpdate()
                ->get();

            if ($assignments->isEmpty() || $assignments->count() !== count(array_unique($assignmentIds))) {
                throw ValidationException::withMessages(['assignments' => 'Choose completed jobs of this linguist that are not on a payout yet.']);
            }

            $payout = new LinguistPayout(['note' => $note]);
            $payout->forceFill([
                'reference' => $this->newReference(),
                'linguist_id' => $linguist->id,
                'amount_cents' => (int) $assignments->sum('payout_cents'),
                'currency' => 'USD',
                'status' => PayoutStatus::Pending,
                'method' => $linguist->payout_method,
                'created_by' => $by->id,
            ])->save();

            Assignment::query()->whereKey($assignments->modelKeys())->update(['payout_id' => $payout->id]);

            $this->activity->payment('linguist_payout.created', "{$by->name} created payout {$payout->reference} of ".Money::display($payout->amount_cents)." for {$linguist->fullName()}", $payout, ['jobs' => $assignments->count()], $by);

            return $payout;
        });
    }

    /** @throws ValidationException */
    public function markPaid(LinguistPayout $payout, string $reference, Admin $by): LinguistPayout
    {
        return DB::transaction(function () use ($payout, $reference, $by): LinguistPayout {
            $payout = LinguistPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== PayoutStatus::Pending) {
                throw ValidationException::withMessages(['payout' => 'Only pending payouts can be marked as paid.']);
            }

            $payout->forceFill(['status' => PayoutStatus::Paid, 'paid_reference' => $reference, 'paid_at' => now(), 'paid_by' => $by->id])->save();
            $this->activity->payment('linguist_payout.paid', "{$by->name} marked payout {$payout->reference} as paid", $payout, ['reference' => $reference], $by);

            return $payout;
        });
    }

    /** Cancel a pending payout; its jobs go back to "not on a payout". @throws ValidationException */
    public function cancel(LinguistPayout $payout, Admin $by): LinguistPayout
    {
        return DB::transaction(function () use ($payout, $by): LinguistPayout {
            $payout = LinguistPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== PayoutStatus::Pending) {
                throw ValidationException::withMessages(['payout' => 'Only pending payouts can be cancelled.']);
            }

            Assignment::query()->where('payout_id', $payout->id)->update(['payout_id' => null]);
            $payout->forceFill(['status' => PayoutStatus::Cancelled])->save();
            $this->activity->payment('linguist_payout.cancelled', "{$by->name} cancelled payout {$payout->reference}", $payout, [], $by);

            return $payout;
        });
    }

    private function newReference(): string
    {
        do {
            $reference = 'PO-'.now()->format('ym').'-'.random_int(1000, 9999);
        } while (LinguistPayout::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
