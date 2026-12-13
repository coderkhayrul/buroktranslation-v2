<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\LinguistApplicationStatus;
use App\Models\Admin;
use App\Models\LinguistApplication;

class LinguistApplicationPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    /** Includes downloading the CV. */
    public function view(Admin $admin, LinguistApplication $application): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsView);
    }

    public function decide(Admin $admin, LinguistApplication $application): bool
    {
        return $admin->hasPermission(AdminPermission::LinguistsManage) && $application->status === LinguistApplicationStatus::Pending;
    }
}
