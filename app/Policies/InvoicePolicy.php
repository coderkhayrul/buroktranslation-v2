<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Invoice;

class InvoicePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    public function view(Admin $admin, Invoice $invoice): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    /** Issue monthly invoices for business accounts now (normally done on the 1st). */
    public function generate(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsManage);
    }
}
