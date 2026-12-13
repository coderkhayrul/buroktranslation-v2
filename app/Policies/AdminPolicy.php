<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;

class AdminPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermission(AdminPermission::AdminsView);
    }

    public function create(Admin $actor): bool
    {
        return $actor->hasPermission(AdminPermission::AdminsManage);
    }

    /** Only a Super Admin can edit another Super Admin. */
    public function update(Admin $actor, Admin $target): bool
    {
        return $actor->hasPermission(AdminPermission::AdminsManage)
            && (! $target->isSuperAdmin() || $actor->isSuperAdmin());
    }

    public function delete(Admin $actor, Admin $target): bool
    {
        return $this->update($actor, $target) && ! $actor->is($target);
    }
}
