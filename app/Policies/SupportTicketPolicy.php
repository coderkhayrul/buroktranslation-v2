<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\SupportTicket;

/** Support tickets: "support.view" to read, "support.manage" to open, reply, assign and change status. */
class SupportTicketPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::SupportView);
    }

    public function view(Admin $admin, SupportTicket $ticket): bool
    {
        return $admin->hasPermission(AdminPermission::SupportView);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }

    public function reply(Admin $admin, SupportTicket $ticket): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }

    public function update(Admin $admin, SupportTicket $ticket): bool
    {
        return $admin->hasPermission(AdminPermission::SupportManage);
    }
}
