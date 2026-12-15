<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Order;

/** Admins only: "orders.view" to see, "orders.manage" to change. */
class OrderPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::OrdersView);
    }

    public function view(Admin $admin, Order $model): bool
    {
        return $admin->hasPermission(AdminPermission::OrdersView);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::OrdersManage);
    }

    public function manage(Admin $admin, Order $model): bool
    {
        return $admin->hasPermission(AdminPermission::OrdersManage);
    }
}
