<?php

declare(strict_types=1);

namespace App\Services\Linguist;

use App\Enums\LinguistStatus;
use App\Models\Admin;
use App\Models\Linguist;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Support\Facades\DB;

/**
 * Linguist approval workflow: pending -> approved <-> suspended.
 * Status is not mass assignable; it only changes here.
 */
class LinguistAccountService
{
    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    public function approve(Linguist $linguist, Admin $actor): Linguist
    {
        return DB::transaction(function () use ($linguist, $actor): Linguist {
            $from = $linguist->status;

            $linguist->forceFill([
                'status' => LinguistStatus::Approved,
                'approved_at' => now(),
                'approved_by' => $actor->getKey(),
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            $this->activity->admin('linguist.approved', $actor->name.' approved linguist '.$linguist->fullName(), $linguist, [
                'from' => $from->value,
            ], $actor);

            return $linguist;
        });
    }

    public function suspend(Linguist $linguist, Admin $actor, string $reason): Linguist
    {
        return DB::transaction(function () use ($linguist, $actor, $reason): Linguist {
            $from = $linguist->status;

            $linguist->forceFill([
                'status' => LinguistStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => $reason,
                'remember_token' => null,
            ])->save();

            $this->activity->security('linguist.suspended', $actor->name.' suspended linguist '.$linguist->fullName(), $linguist, [
                'from' => $from->value,
                'reason' => $reason,
            ], $actor);

            return $linguist;
        });
    }
}
