<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Every permission an admin role can hold. Values are stored in permissions.slug
 * and registered as Gate abilities, so they are used as-is with can() and @can.
 */
enum AdminPermission: string
{
    case DashboardView = 'dashboard.view';

    case OrdersView = 'orders.view';
    case OrdersManage = 'orders.manage';

    case PaymentsView = 'payments.view';
    case PaymentsRefund = 'payments.refund';
    case PaymentsManage = 'payments.manage';
    case PromoCodesManage = 'promo_codes.manage';

    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';

    case LinguistsView = 'linguists.view';
    case LinguistsManage = 'linguists.manage';
    case LinguistPayoutsManage = 'linguists.payouts';

    case ContentManage = 'content.manage';
    case SettingsManage = 'settings.manage';

    case SupportView = 'support.view';
    case SupportManage = 'support.manage';

    case AdminsView = 'admins.view';
    case AdminsManage = 'admins.manage';
    case RolesManage = 'roles.manage';
    case ActivityLogsView = 'activity_logs.view';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'View dashboard',
            self::OrdersView => 'View orders',
            self::OrdersManage => 'Manage and assign orders',
            self::PaymentsView => 'View payments and invoices',
            self::PaymentsRefund => 'Issue refunds',
            self::PaymentsManage => 'Verify bank transfers and generate invoices',
            self::PromoCodesManage => 'Manage promo codes',
            self::CustomersView => 'View customers',
            self::CustomersManage => 'Edit customers',
            self::LinguistsView => 'View linguists',
            self::LinguistsManage => 'Approve and suspend linguists',
            self::LinguistPayoutsManage => 'Record linguist payouts',
            self::ContentManage => 'Edit pages, blog and FAQ',
            self::SettingsManage => 'Change site settings',
            self::SupportView => 'View tickets and messages',
            self::SupportManage => 'Reply to tickets and messages',
            self::AdminsView => 'View admins',
            self::AdminsManage => 'Create, edit and remove admins',
            self::RolesManage => 'Manage roles and permissions',
            self::ActivityLogsView => 'View the activity log',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::DashboardView => 'General',
            self::OrdersView, self::OrdersManage => 'Orders',
            self::PaymentsView, self::PaymentsRefund, self::PaymentsManage, self::PromoCodesManage => 'Finance',
            self::CustomersView, self::CustomersManage => 'Customers',
            self::LinguistsView, self::LinguistsManage, self::LinguistPayoutsManage => 'Linguists',
            self::ContentManage, self::SettingsManage => 'Content and settings',
            self::SupportView, self::SupportManage => 'Support',
            self::AdminsView, self::AdminsManage, self::RolesManage, self::ActivityLogsView => 'System',
        };
    }
}
