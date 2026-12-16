<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AdminPermission as P;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Safe to run again: syncs permissions from the AdminPermission enum and
 * resets the three system roles to their default permission sets.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (P::cases() as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission->value],
                ['name' => $permission->label(), 'group' => $permission->group()],
            );
        }

        $roles = [
            Role::SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Full access, including admins, roles and settings.',
                'permissions' => P::cases(),
            ],
            Role::MANAGER => [
                'name' => 'Manager',
                'description' => 'Runs day-to-day operations: orders, linguists, customers, payments and content.',
                'permissions' => [
                    P::DashboardView, P::OrdersView, P::OrdersManage, P::PaymentsView, P::PaymentsRefund, P::PaymentsManage, P::PromoCodesManage,
                    P::CustomersView, P::CustomersManage, P::LinguistsView, P::LinguistsManage, P::LinguistPayoutsManage,
                    P::ContentManage, P::SupportView, P::SupportManage, P::AdminsView, P::ActivityLogsView,
                ],
            ],
            Role::SUPPORT_REVIEWER => [
                'name' => 'Support/Reviewer',
                'description' => 'Answers customers and reviews orders. Read-only for finance.',
                'permissions' => [
                    P::DashboardView, P::OrdersView, P::OrdersManage, P::PaymentsView,
                    P::CustomersView, P::LinguistsView, P::SupportView, P::SupportManage,
                ],
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'description' => $data['description'], 'is_system' => true],
            );

            $ids = Permission::query()
                ->whereIn('slug', array_map(fn (P $p): string => $p->value, $data['permissions']))
                ->pluck('id');

            $role->permissions()->sync($ids);
        }
    }
}
