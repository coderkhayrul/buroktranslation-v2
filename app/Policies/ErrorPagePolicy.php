<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\ErrorPage;

class ErrorPagePolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermission(AdminPermission::SettingsManage);
    }

    public function update(Admin $actor, ErrorPage $page): bool
    {
        return $actor->hasPermission(AdminPermission::SettingsManage);
    }
}
