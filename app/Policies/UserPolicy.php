<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\User;

/** Customer accounts in the admin panel: "customers.view" to see, "customers.manage" to suspend or restore. */
class UserPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function view(Admin $admin, User $customer): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function manage(Admin $admin, User $customer): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersManage);
    }
}
