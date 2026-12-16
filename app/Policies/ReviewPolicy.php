<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Review;

/** Review moderation: "customers.view" to read, "customers.manage" to approve, hide, feature and reply. */
class ReviewPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function view(Admin $admin, Review $review): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function moderate(Admin $admin, Review $review): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersManage);
    }
}
