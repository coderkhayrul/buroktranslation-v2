<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\PayoutStatus;
use App\Models\Admin;
use App\Models\LinguistPayout;

class LinguistPayoutPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    public function view(Admin $admin, LinguistPayout $payout): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistPayoutsManage);
    }

    /** Mark paid or cancel. */
    public function settle(Admin $admin, LinguistPayout $payout): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistPayoutsManage) && $payout->status === PayoutStatus::Pending;
    }
}
