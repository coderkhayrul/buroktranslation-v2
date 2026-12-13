<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\DocumentType;

/** Catalogue data: anyone with "content.manage" can manage it. */
class DocumentTypePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function update(Admin $admin, DocumentType $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }

    public function delete(Admin $admin, DocumentType $model): bool
    {
        return $admin->hasPermission(AdminPermission::ContentManage);
    }
}
