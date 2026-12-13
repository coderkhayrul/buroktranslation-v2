<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\Payment;

class PaymentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    public function view(Admin $admin, Payment $payment): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsView);
    }

    /** Confirm a bank transfer arrived. */
    public function verify(Admin $admin, Payment $payment): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsManage)
            && $payment->gateway === PaymentGateway::BankTransfer
            && $payment->status === PaymentStatus::AwaitingTransfer;
    }

    public function refund(Admin $admin, Payment $payment): bool
    {
        return $admin->hasPermission(AdminPermission::PaymentsRefund) && $payment->isRefundable();
    }
}
