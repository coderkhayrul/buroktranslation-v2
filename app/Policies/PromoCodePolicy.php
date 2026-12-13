<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\PromoCode;

class PromoCodePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PromoCodesManage);
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission(AdminPermission::PromoCodesManage);
    }

    public function update(Admin $admin, PromoCode $promoCode): bool
    {
        return $admin->hasPermission(AdminPermission::PromoCodesManage);
    }

    /** Codes already used on paid orders stay (switch them off instead), so order history keeps its link. */
    public function delete(Admin $admin, PromoCode $promoCode): bool
    {
        return $admin->hasPermission(AdminPermission::PromoCodesManage) && $promoCode->redemptions_count === 0;
    }
}
