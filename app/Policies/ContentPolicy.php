<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

/** CMS content (media, pages, blog, FAQ): anyone with "content.manage" can manage it. */
abstract class ContentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function update(Admin $admin, Model $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function delete(Admin $admin, Model $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }
}
