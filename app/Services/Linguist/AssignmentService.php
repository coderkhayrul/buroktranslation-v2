<?php

declare(strict_types=1);

namespace App\Services\Linguist;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Enums\OrderFileKind;
use App\Enums\PayoutStatus;
use App\Enums\ServiceType;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\AssignmentNote;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\OrderFile;
use App\Enums\OrderStatus;
use App\Notifications\Linguist\AssignmentOffered;
use App\Services\Orders\OrderNotifier;
use App\Services\Orders\OrderStatusService;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Orders\OrderFileService;
use App\Services\Pricing\Money;
use App\Services\Settings\SettingService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminNotificationService;
use App\Enums\AdminNotificationType;

/**
 * The assignment workflow between admins and linguists. Every status change happens here,
 * on a locked row, and only from the statuses that allow it.
 */
class AssignmentService
{
    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly OrderFileService $files,
        private readonly SettingService $settings,
        private readonly OrderStatusService $orderStatus,
        private readonly OrderNotifier $notifier,
        private readonly AdminNotificationService $adminAlerts,
    ) {}

    // ------------------------------------------------------------------ lists

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Assignment>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Assignment::query()
            ->with(['order:id,number,customer_name,service_type', 'linguist:id,first_name,last_name', 'source:id,name_en', 'target:id,name_en'])
            ->when($filters['q'], function (Builder $query, string $q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->whereHas('order', fn (Builder $o) => $o->where('number', 'like', $like)->orWhere('customer_name', 'like', $like))
                    ->orWhereHas('linguist', fn (Builder $l) => $l->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->when(AssignmentStatus::tryFrom((string) $filters['status']), fn (Builder $query, AssignmentStatus $s) => $query->where('status', $s->value))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->active()->orderBy('due_at'), fn (Builder $query) => $query->latest())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(?Linguist $linguist = null): array
    {
        $counts = Assignment::query()
            ->when($linguist, fn (Builder $q, Linguist $l) => $q->where('linguist_id', $l->id))
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n): int => (int) $n)->all();
        $active = array_sum(array_intersect_key($counts, array_flip(AssignmentStatus::activeValues())));

        return ['all' => array_sum($counts), 'active' => $active, ...$counts];
    }

    /**
     * The linguist's own assignments. Tabs: active (default), offered, delivered, completed, closed.
     *
     * @return LengthAwarePaginator<int, Assignment>
     */
    public function forLinguist(Linguist $linguist, string $tab, int $perPage = 20): LengthAwarePaginator
    {
        $statuses = match ($tab) {
            'offered' => [AssignmentStatus::Offered],
            'delivered' => [AssignmentStatus::Delivered],
            'completed' => [AssignmentStatus::Completed],
            'closed' => [AssignmentStatus::Declined, AssignmentStatus::Cancelled],
            default => [AssignmentStatus::Accepted, AssignmentStatus::InProgress, AssignmentStatus::RevisionRequested],
        };

        return Assignment::query()
            ->where('linguist_id', $linguist->id)
            ->whereIn('status', array_map(fn (AssignmentStatus $s): string => $s->value, $statuses))
            ->with(['order:id,number,service_type', 'source:id,name_en', 'target:id,name_en'])
            ->when(in_array($tab, ['completed', 'closed'], true), fn (Builder $q) => $q->latest('updated_at'), fn (Builder $q) => $q->orderBy('due_at'))
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Open work for the dashboard, soonest deadline first. @return Collection<int, Assignment> */
    public function activeFor(Linguist $linguist, int $limit = 6): Collection
    {
        return Assignment::query()
            ->where('linguist_id', $linguist->id)
            ->active()
            ->with(['order:id,number,service_type', 'source:id,name_en', 'target:id,name_en'])
            ->orderBy('due_at')
            ->limit($limit)
            ->get();
    }

    /** @return array{month_cents: int, month_jobs: int, pending_cents: int, paid_cents: int} */
    public function earnings(Linguist $linguist): array
    {
        $tz = (string) config('app.display_timezone', 'UTC');
        $monthStart = CarbonImmutable::now($tz)->startOfMonth()->utc();
        $completed = Assignment::query()->where('linguist_id', $linguist->id)->where('status', AssignmentStatus::Completed->value);

        $month = (clone $completed)->where('completed_at', '>=', $monthStart);
        $paid = (clone $completed)->whereHas('payout', fn (Builder $q) => $q->where('status', PayoutStatus::Paid->value));
        $pending = (clone $completed)->where(fn (Builder $q) => $q->whereNull('payout_id')->orWhereHas('payout', fn (Builder $p) => $p->where('status', PayoutStatus::Pending->value)));

        return [
            'month_cents' => (int) $month->sum('payout_cents'),
            'month_jobs' => $month->count(),
            'pending_cents' => (int) $pending->sum('payout_cents'),
            'paid_cents' => (int) $paid->sum('payout_cents'),
        ];
    }

    // ------------------------------------------------------------------ admin actions

    /**
     * @param  array{source_language_id: int, target_language_id: int, units: int, rate: ?string, due_at: \DateTimeInterface, instructions: ?string}  $data
     * @param  list<UploadedFile>  $sourceFiles
     *
     * @throws ValidationException
     */
    public function assign(Order $order, Linguist $linguist, array $data, array $sourceFiles, Admin $by): Assignment
    {
        if ($linguist->status !== LinguistStatus::Approved) {
            throw ValidationException::withMessages(['linguist_id' => 'Only approved linguists can be given work.']);
        }

        $hasPair = $linguist->languagePairs()->where('source_language_id', $data['source_language_id'])->where('target_language_id', $data['target_language_id'])->exists();

        if (! $hasPair) {
            throw ValidationException::withMessages(['linguist_id' => 'This linguist does not translate this language pair.']);
        }

        $unit = $order->service_type->unit();
        $rateMicros = $data['rate'] !== null ? Money::toMicros($data['rate']) : $linguist->rateMicros($unit);

        if ($rateMicros === null || $rateMicros < 1) {
            throw ValidationException::withMessages(['rate' => "Set the linguist's {$unit} rate first, or enter a rate for this assignment."]);
        }

        $assignment = DB::transaction(function () use ($order, $linguist, $data, $sourceFiles, $by, $unit, $rateMicros): Assignment {
            Order::query()->lockForUpdate()->findOrFail($order->id);

            $duplicate = Assignment::query()->where('order_id', $order->id)->where('linguist_id', $linguist->id)
                ->where('target_language_id', $data['target_language_id'])->active()->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['linguist_id' => 'This linguist already has this order in this language.']);
            }

            $assignment = new Assignment([
                'order_id' => $order->id,
                'linguist_id' => $linguist->id,
                'source_language_id' => $data['source_language_id'],
                'target_language_id' => $data['target_language_id'],
                'unit' => $unit,
                'units' => $data['units'],
                'rate_micros' => $rateMicros,
                'payout_cents' => Money::microsToCents($data['units'] * $rateMicros),
                'due_at' => $data['due_at'],
                'instructions' => $data['instructions'],
            ]);
            $assignment->forceFill(['status' => AssignmentStatus::Offered, 'assigned_by' => $by->id])->save();

            foreach ($sourceFiles as $file) {
                $this->files->store($order, $file, OrderFileKind::Source, $by);
            }

            $this->activity->order('assignment.created', "{$by->name} assigned {$order->number} to {$linguist->fullName()}", $assignment, ['payout_cents' => $assignment->payout_cents], $by);

            return $assignment;
        });

        if ((bool) $this->settings->get('notifications.linguist_assigned_linguist_email', true)) {
            $linguist->notify(new AssignmentOffered($assignment));
        }

        return $assignment;
    }

    /** @param list<UploadedFile> $files */
    public function addSourceFiles(Assignment $assignment, array $files, Admin $by): void
    {
        foreach ($files as $file) {
            $this->files->store($assignment->order, $file, OrderFileKind::Source, $by);
        }

        $this->activity->order('assignment.source_added', "{$by->name} added ".count($files)." source file(s) to {$assignment->order->number}", $assignment, [], $by);
    }

    /** @throws ValidationException */
    public function complete(Assignment $assignment, Admin $by): Assignment
    {
        return $this->transition($assignment, [AssignmentStatus::Delivered], function (Assignment $a) use ($by): void {
            $a->forceFill(['status' => AssignmentStatus::Completed, 'completed_at' => now()])->save();
            $this->activity->order('assignment.completed', "{$by->name} approved the delivery for {$a->order->number}", $a, ['payout_cents' => $a->payout_cents], $by);
        });
    }

    /** @throws ValidationException */
    public function requestRevision(Assignment $assignment, Admin $by, string $note, bool $fromCustomer): Assignment
    {
        return $this->transition($assignment, [AssignmentStatus::Delivered], function (Assignment $a) use ($by, $note, $fromCustomer): void {
            $a->forceFill(['status' => AssignmentStatus::RevisionRequested])->save();
            $this->note($a, $by, $note, true, $fromCustomer);
            $this->activity->order('assignment.revision_requested', "{$by->name} asked for a revision on {$a->order->number}", $a, ['from_customer' => $fromCustomer], $by);
            $this->orderStatus->move($a->order, OrderStatus::Translating, [OrderStatus::InReview, OrderStatus::Delivered], $by);
        });
    }

    /** @throws ValidationException */
    public function cancel(Assignment $assignment, Admin $by, string $reason): Assignment
    {
        $open = array_filter(AssignmentStatus::cases(), fn (AssignmentStatus $s): bool => $s->isActive());

        return $this->transition($assignment, array_values($open), function (Assignment $a) use ($by, $reason): void {
            $a->forceFill(['status' => AssignmentStatus::Cancelled])->save();
            $this->note($a, $by, 'Cancelled: '.$reason, false, false);
            $this->activity->order('assignment.cancelled', "{$by->name} cancelled the assignment for {$a->order->number}", $a, ['reason' => $reason], $by);
        });
    }

    public function addNote(Assignment $assignment, Admin $by, string $body, bool $fromCustomer): AssignmentNote
    {
        return $this->note($assignment, $by, $body, false, $fromCustomer);
    }

    // ------------------------------------------------------------------ linguist actions

    /** @throws ValidationException */
    public function accept(Assignment $assignment, Linguist $linguist): Assignment
    {
        $accepted = $this->transition($assignment, [AssignmentStatus::Offered], function (Assignment $a) use ($linguist): void {
            $a->forceFill(['status' => AssignmentStatus::Accepted, 'accepted_at' => now()])->save();
            $this->activity->order('assignment.accepted', "{$linguist->fullName()} accepted {$a->order->number}", $a, [], $linguist);
        });

        // The customer hears about the linguist once one has said yes, not on every offer.
        $this->notifier->linguistAssigned($accepted->loadMissing('order', 'linguist'));

        return $accepted;
    }

    /** @throws ValidationException */
    public function decline(Assignment $assignment, Linguist $linguist, string $reason): Assignment
    {
        return $this->transition($assignment, [AssignmentStatus::Offered], function (Assignment $a) use ($linguist, $reason): void {
            $a->forceFill(['status' => AssignmentStatus::Declined, 'decline_reason' => $reason])->save();
            $this->activity->order('assignment.declined', "{$linguist->fullName()} declined {$a->order->number}", $a, ['reason' => $reason], $linguist);
        });
    }

    /** @throws ValidationException */
    public function start(Assignment $assignment, Linguist $linguist): Assignment
    {
        return $this->transition($assignment, [AssignmentStatus::Accepted], function (Assignment $a) use ($linguist): void {
            $a->forceFill(['status' => AssignmentStatus::InProgress, 'started_at' => now()])->save();
            $this->activity->order('assignment.started', "{$linguist->fullName()} started {$a->order->number}", $a, [], $linguist);
            $this->orderStatus->move($a->order, OrderStatus::Translating, [OrderStatus::Received, OrderStatus::FilesChecked], $linguist);
        });
    }

    /** @throws ValidationException */
    public function upload(Assignment $assignment, Linguist $linguist, UploadedFile $file, OrderFileKind $kind): OrderFile
    {
        if ($kind === OrderFileKind::Source || ! $assignment->fresh()->status->acceptsUploads()) {
            throw ValidationException::withMessages(['file' => 'Files can be uploaded while the assignment is in progress or a revision is requested.']);
        }

        $stored = $this->files->store($assignment->order, $file, $kind, $linguist, $assignment);

        $this->adminAlerts->notify(
            AdminNotificationType::LinguistUpload,
            $linguist->fullName().' uploaded a '.mb_strtolower($kind->label()).' for :strong.',
            (string) $assignment->order->number,
            route('admin.assignments.show', $assignment, false),
        );

        return $stored;
    }

    /** The linguist removes a file they uploaded, before delivering. @throws ValidationException */
    public function removeUpload(Assignment $assignment, OrderFile $file): void
    {
        if ($file->assignment_id !== $assignment->id || $file->kind === OrderFileKind::Source || ! $assignment->fresh()->status->acceptsUploads()) {
            throw ValidationException::withMessages(['file' => 'This file can no longer be removed.']);
        }

        $this->files->delete($file);
    }

    /** @throws ValidationException */
    public function deliver(Assignment $assignment, Linguist $linguist): Assignment
    {
        return $this->transition($assignment, [AssignmentStatus::InProgress, AssignmentStatus::RevisionRequested], function (Assignment $a) use ($linguist): void {
            $uploaded = $a->deliveredFiles()->pluck('kind')->map(fn ($k) => $k instanceof OrderFileKind ? $k : OrderFileKind::from($k));

            if (! $uploaded->contains(OrderFileKind::Translation)) {
                throw ValidationException::withMessages(['assignment' => 'Upload the translated file before delivering.']);
            }

            if ($a->order->service_type === ServiceType::Certified && ! $uploaded->contains(OrderFileKind::Certificate)) {
                throw ValidationException::withMessages(['assignment' => 'This is a certified translation: upload the signed certificate before delivering.']);
            }

            $a->forceFill(['status' => AssignmentStatus::Delivered, 'delivered_at' => now()])->save();
            $this->activity->order('assignment.delivered', "{$linguist->fullName()} delivered {$a->order->number}", $a, [], $linguist);
            $this->orderStatus->move($a->order, OrderStatus::InReview, [OrderStatus::Translating], $linguist);
        });
    }

    // ------------------------------------------------------------------ internals

    /**
     * Lock the row, check its status, apply the change.
     *
     * @param  list<AssignmentStatus>  $from
     * @param  Closure(Assignment): void  $change
     *
     * @throws ValidationException
     */
    private function transition(Assignment $assignment, array $from, Closure $change): Assignment
    {
        return DB::transaction(function () use ($assignment, $from, $change): Assignment {
            $locked = Assignment::query()->with('order')->lockForUpdate()->findOrFail($assignment->id);

            if (! in_array($locked->status, $from, true)) {
                throw ValidationException::withMessages(['assignment' => "This assignment is {$locked->status->label()}, so that can't be done now."]);
            }

            $change($locked);

            return $locked;
        });
    }

    private function note(Assignment $assignment, Admin $by, string $body, bool $isRevision, bool $fromCustomer): AssignmentNote
    {
        $note = new AssignmentNote(['body' => $body, 'is_revision' => $isRevision, 'from_customer' => $fromCustomer]);
        $note->forceFill(['assignment_id' => $assignment->id, 'admin_id' => $by->id])->save();

        return $note;
    }
}
