<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Role;

class RolePolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermission(AdminPermission::RolesManage);
    }

    public function create(Admin $actor): bool
    {
        return $actor->hasPermission(AdminPermission::RolesManage);
    }

    /** The Super Admin role always holds every permission. */
    public function update(Admin $actor, Role $role): bool
    {
        return $actor->hasPermission(AdminPermission::RolesManage) && ! $role->isSuperAdmin();
    }

    public function delete(Admin $actor, Role $role): bool
    {
        return $actor->hasPermission(AdminPermission::RolesManage) && ! $role->is_system;
    }
}
