<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Linguist;

class LinguistPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    public function view(Admin $admin, Linguist $linguist): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    /** Edit the profile, approve, suspend or reactivate. */
    public function update(Admin $admin, Linguist $linguist): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsManage);
    }
}
