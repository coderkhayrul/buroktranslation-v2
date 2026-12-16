<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\ContactMessage;

/** Contact-form inquiries: "support.view" to read, "support.manage" to reply, archive, convert and delete. */
class ContactMessagePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::SupportView);
    }

    public function view(Admin $admin, ContactMessage $message): bool
    {
        return $admin->hasPermission(AdminPermission::SupportView);
    }

    public function reply(Admin $admin, ContactMessage $message): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }

    public function update(Admin $admin, ContactMessage $message): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }

    public function delete(Admin $admin, ContactMessage $message): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }
}
