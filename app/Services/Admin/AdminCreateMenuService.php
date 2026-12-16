<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\BlogPost;
use App\Models\BusinessAccount;
use App\Models\CmsPage;
use App\Models\DocumentType;
use App\Models\Faq;
use App\Models\Language;
use App\Models\PromoCode;
use App\Models\Quote;
use App\Models\Role;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Topbar "Create" menu: one entry per admin create page that exists, shown only when the signed-in admin
 * passes the same checks the page itself makes (the model policy's create ability, plus any route-level
 * permission or role). Switched-off features (config/features.php) are left out.
 *
 * There is deliberately no "new order", "new customer" or "new invoice": customers place orders and register
 * themselves, admins turn a quote into an order, and invoices belong to business accounts.
 */
class AdminCreateMenuService
{
    /**
     * group => list of [label, Font Awesome icon, route name, model class, extra check].
     *
     * @return array<string, list<array{0: string, 1: string, 2: string, 3: class-string, 4?: callable(Admin): bool}>>
     */
    private function definitions(): array
    {
        return [
            'Orders' => [
                ['New quote', 'fa-file-invoice', 'admin.quotes.create', Quote::class],
                ['Assign a linguist', 'fa-user-check', 'admin.assignments.create', Assignment::class],
            ],
            'Customers' => [
                ['New business account', 'fa-building', 'admin.business-accounts.create', BusinessAccount::class, fn (): bool => BusinessAccount::enabled()],
                ['New support ticket', 'fa-headset', 'admin.tickets.create', SupportTicket::class],
            ],
            'Finance' => [
                ['New promo code', 'fa-ticket', 'admin.promo-codes.create', PromoCode::class],
            ],
            'Content' => [
                ['Write a blog post', 'fa-pen-nib', 'admin.blog.create', BlogPost::class],
                ['New page', 'fa-file-circle-plus', 'admin.pages.create', CmsPage::class],
                ['New FAQ', 'fa-circle-question', 'admin.faqs.create', Faq::class],
                ['New language', 'fa-language', 'admin.languages.create', Language::class],
                ['New document type', 'fa-file-lines', 'admin.document-types.create', DocumentType::class],
            ],
            'Team' => [
                // The admins routes also need admins.view; roles are Super Admins only (routes/admin.php).
                ['New admin', 'fa-user-shield', 'admin.admins.create', Admin::class, fn (Admin $a): bool => $a->hasPermission(AdminPermission::AdminsView)],
                ['New role', 'fa-users-gear', 'admin.roles.create', Role::class, fn (Admin $a): bool => $a->isSuperAdmin()],
            ],
        ];
    }

    /**
     * The groups and items this admin may use, in menu order; empty groups are dropped.
     *
     * @return array<string, list<array{label: string, icon: string, url: string, route: string}>>
     */
    public function groupsFor(?Admin $admin): array
    {
        if ($admin === null || ! $admin->is_active) {
            return [];
        }

        $gate = Gate::forUser($admin);
        $groups = [];

        foreach ($this->definitions() as $group => $items) {
            foreach ($items as $item) {
                [$label, $icon, $route, $model] = $item;
                $extra = $item[4] ?? null;

                if (! Route::has($route) || ! $gate->allows('create', $model) || ($extra !== null && ! $extra($admin))) {
                    continue;
                }

                $groups[$group][] = ['label' => $label, 'icon' => $icon, 'url' => route($route), 'route' => $route];
            }
        }

        return $groups;
    }
}
