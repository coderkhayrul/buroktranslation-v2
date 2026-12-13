<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\AssignmentStatus;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;

/** Admins by permission; linguists only ever their own assignments. */
class AssignmentPolicy
{
    public function viewAny(Admin|Linguist $user): bool
    {
        return $user instanceof Linguist || $user->hasPermission(AdminPermission::OrdersView);
    }

    public function view(Admin|Linguist $user, Assignment $assignment): bool
    {
        return $user instanceof Linguist
            ? $assignment->linguist_id === $user->id
            : $user->hasPermission(AdminPermission::OrdersView);
    }

    public function create(Admin|Linguist $user): bool
    {
        return $user instanceof Admin && $user->hasPermission(AdminPermission::OrdersManage);
    }

    /** Approve, request a revision, cancel, add notes and source files. */
    public function manage(Admin|Linguist $user, Assignment $assignment): bool
    {
        return $user instanceof Admin && $user->hasPermission(AdminPermission::OrdersManage);
    }

    /** Accept or decline an offer. */
    public function respond(Admin|Linguist $user, Assignment $assignment): bool
    {
        return $user instanceof Linguist && $assignment->linguist_id === $user->id && $assignment->status === AssignmentStatus::Offered;
    }

    /** Start, upload and deliver (the service checks the status for each step). */
    public function work(Admin|Linguist $user, Assignment $assignment): bool
    {
        return $user instanceof Linguist && $assignment->linguist_id === $user->id && $assignment->status->isActive();
    }
}
