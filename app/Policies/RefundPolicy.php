<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\RefundStatus;
use App\Models\Admin;
use App\Models\Refund;

class RefundPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    public function view(Admin $admin, Refund $refund): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    /** Approve or reject a request. */
    public function decide(Admin $admin, Refund $refund): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsRefund) && $refund->status === RefundStatus::Requested;
    }

    /** Send again a refund that never reached the gateway. */
    public function retry(Admin $admin, Refund $refund): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsRefund)
            && $refund->status === RefundStatus::Processing
            && $refund->gateway_reference === null;
    }
}
