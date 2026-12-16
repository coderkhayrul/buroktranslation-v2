<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\TeamRole;
use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\User;

/**
 * Admin panel: "customers.view" to see, "customers.manage" to change rates, terms, seats and members.
 * Customer portal: the owner edits the company; the owner and admins manage the team.
 */
class BusinessAccountPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function view(Admin $admin, BusinessAccount $account): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersView);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersManage);
    }

    public function manage(Admin $admin, BusinessAccount $account): bool
    {
        return $admin->hasPermission(AdminPermission::CustomersManage);
    }

    public function manageTeam(User $user, BusinessAccount $account): bool
    {
        return $user->business_account_id === $account->id && $user->managesTeam();
    }

    public function editCompany(User $user, BusinessAccount $account): bool
    {
        return $user->business_account_id === $account->id && $user->team_role === TeamRole::Owner;
    }
}
