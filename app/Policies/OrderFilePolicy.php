<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\AssignmentStatus;
use App\Enums\OrderFileKind;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\OrderFile;

/**
 * Admins with "orders.view" can download any order file. A linguist can download source files only of
 * orders they hold an open assignment for, and only the files they delivered themselves.
 */
class OrderFilePolicy
{
    public function download(Admin|Linguist $user, OrderFile $file): bool
    {
        if ($user instanceof Admin) {
            return $user->hasPermission(AdminPermission::OrdersView);
        }

        if ($file->kind !== OrderFileKind::Source) {
            return $file->assignment !== null && $file->assignment->linguist_id === $user->id && $file->assignment->status->isActive();
        }

        return Assignment::query()
            ->where('order_id', $file->order_id)
            ->where('linguist_id', $user->id)
            ->whereIn('status', AssignmentStatus::activeValues())
            ->exists();
    }

    public function delete(Admin|Linguist $user, OrderFile $file): bool
    {
        if ($user instanceof Admin) {
            return $user->hasPermission(AdminPermission::OrdersManage);
        }

        return $file->kind !== OrderFileKind::Source && $file->uploaded_by_linguist_id === $user->id;
    }
}
