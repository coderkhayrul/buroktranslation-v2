<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Language;

/** Catalogue data: anyone with "content.manage" can manage it. */
class LanguagePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function update(Admin $admin, Language $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function delete(Admin $admin, Language $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }
}
