<?php

declare(strict_types=1);

use App\Enums\AdminPermission as P;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\Catalog;
use App\Http\Controllers\Admin\Content;
use App\Http\Controllers\Admin\Finance;
use App\Http\Controllers\Admin\Linguists;
use App\Http\Controllers\Admin\Customers;
use App\Http\Controllers\Admin\Orders;
use App\Http\Controllers\Admin\Reviews;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\Settings;
use App\Http\Controllers\Admin\Support;
use App\Models\Role;
use App\Services\Content\ErrorPageService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel (guard: admin) — loaded with the "web" middleware group
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function (): void {

    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');

        Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.store');
    });

    // auth.session: a password change (or "Sign out of other browsers") ends the admin's other sessions.
    Route::middleware(['auth:admin', 'auth.session', 'admin.active', 'admin.timezone'])->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        // Topbar profile menu: My profile and Account settings (always the signed-in admin's own account).
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('account/settings', [ProfileController::class, 'settings'])->name('account.settings');
        Route::put('account/settings/profile', [ProfileController::class, 'updateProfile'])->middleware('throttle:20,1')->name('account.profile.update');
        Route::put('account/settings/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password.update');
        Route::post('account/settings/sessions', [ProfileController::class, 'logoutOtherSessions'])->middleware('throttle:6,1')->name('account.sessions.logout');

        // Topbar bell: each admin's own notifications (JSON; send the X-CSRF-TOKEN header).
        Route::get('notifications', [NotificationController::class, 'index'])->middleware('throttle:120,1')->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->middleware('throttle:60,1')->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->middleware('throttle:120,1')->name('notifications.read');

        // Dashboard: live analytics (dashboard.view; the orders table, export and bulk assign check their own policies).
        Route::middleware('admin.permission:'.P::DashboardView->value)->group(function (): void {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
            Route::redirect('dashboard', '/admin');
            Route::get('dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
            Route::get('dashboard/orders', [DashboardController::class, 'orders'])->name('dashboard.orders');
            Route::get('dashboard/export', [DashboardController::class, 'export'])->middleware('throttle:20,1')->name('dashboard.export');
            Route::post('dashboard/bulk-assign', [DashboardController::class, 'bulkAssign'])->middleware('throttle:30,1')->name('dashboard.bulk-assign');

            // Analytics: date-range KPIs, trend, service split and language pairs, with CSV export.
            Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('analytics/export', [AnalyticsController::class, 'export'])->middleware('throttle:20,1')->name('analytics.export');
        });

        // Reports (each report checks the permission of the data it shows).
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/export/{format}', [ReportController::class, 'export'])->whereIn('format', ['csv', 'pdf'])->middleware('throttle:20,1')->name('reports.export');

        Route::resource('admins', AdminController::class)
            ->except('show')
            ->middleware('admin.permission:'.P::AdminsView->value);

        // Roles: Super Admins only, on top of the roles.manage permission.
        Route::resource('roles', RoleController::class)
            ->except('show')
            ->middleware(['admin.role:'.Role::SUPER_ADMIN, 'admin.permission:'.P::RolesManage->value]);

        Route::get('activity-logs', [ActivityLogController::class, 'index'])
            ->middleware('admin.permission:'.P::ActivityLogsView->value)
            ->name('activity-logs.index');

        // Catalogue: languages and document types offered on the site.
        Route::middleware('admin.permission:'.P::ContentManage->value)->group(function (): void {
            Route::resource('languages', Catalog\LanguageController::class)->except('show');
            Route::resource('document-types', Catalog\DocumentTypeController::class)->except('show');
        });

        // CMS: media library, pages / use cases / industries, blog, FAQ and SEO (content.manage; policies check it too).
        Route::middleware('admin.permission:'.P::ContentManage->value)->group(function (): void {
            Route::resource('media', Content\MediaController::class)->except(['create', 'show']);
            Route::resource('pages', Content\CmsPageController::class)->except('show');
            Route::resource('blog', Content\BlogPostController::class)->except('show')->parameters(['blog' => 'post']);
            Route::resource('blog-categories', Content\BlogCategoryController::class)->except(['create', 'show'])->parameters(['blog-categories' => 'category']);
            Route::resource('faqs', Content\FaqController::class)->except('show');
            Route::resource('faq-categories', Content\FaqCategoryController::class)->except(['create', 'show'])->parameters(['faq-categories' => 'faqCategory']);
            Route::get('seo', [Content\SeoController::class, 'edit'])->name('seo.edit');
            Route::put('seo', [Content\SeoController::class, 'update'])->name('seo.update');
        });

        // Support: tickets and contact-form messages (policies check support.view / support.manage).
        Route::get('tickets', [Support\TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/create', [Support\TicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [Support\TicketController::class, 'store'])->middleware('throttle:30,1')->name('tickets.store');
        Route::get('tickets/{ticket}', [Support\TicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/reply', [Support\TicketController::class, 'reply'])->middleware('throttle:60,1')->name('tickets.reply');
        Route::patch('tickets/{ticket}', [Support\TicketController::class, 'update'])->name('tickets.update');

        Route::get('messages', [Support\ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Support\ContactMessageController::class, 'show'])->whereNumber('message')->name('messages.show');
        Route::post('messages/{message}/reply', [Support\ContactMessageController::class, 'reply'])->whereNumber('message')->middleware('throttle:60,1')->name('messages.reply');
        Route::post('messages/{message}/archive', [Support\ContactMessageController::class, 'archive'])->whereNumber('message')->name('messages.archive');
        Route::post('messages/{message}/convert', [Support\ContactMessageController::class, 'convert'])->whereNumber('message')->name('messages.convert');
        Route::delete('messages/{message}', [Support\ContactMessageController::class, 'destroy'])->whereNumber('message')->name('messages.destroy');

        // Linguists. Each action checks its own policy (linguists.view / .manage / .payouts, orders.view / .manage).
        // Orders, quotes and shipping (each controller checks the policy)
        Route::get('orders', [Orders\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Orders\OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/advance', [Orders\OrderController::class, 'advance'])->name('orders.advance');
        Route::post('orders/{order}/deliver', [Orders\OrderController::class, 'deliver'])->name('orders.deliver');
        Route::post('orders/{order}/revision', [Orders\OrderController::class, 'revision'])->name('orders.revision');
        Route::post('orders/{order}/cancel', [Orders\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/notes', [Orders\OrderController::class, 'note'])->name('orders.notes');
        Route::post('orders/{order}/files', [Orders\OrderController::class, 'upload'])->name('orders.files');
        Route::post('orders/{order}/assign', [Orders\OrderController::class, 'assign'])->name('orders.assign');
        Route::post('orders/{order}/reschedule', [Orders\OrderController::class, 'reschedule'])->name('orders.reschedule');
        Route::get('order-files/{file}/preview', [Linguists\OrderFileController::class, 'preview'])->middleware('throttle:120,1')->name('order-files.preview');

        Route::get('quotes', [Orders\QuoteController::class, 'index'])->name('quotes.index');
        Route::get('quotes/create', [Orders\QuoteController::class, 'create'])->name('quotes.create');
        Route::post('quotes', [Orders\QuoteController::class, 'store'])->name('quotes.store');
        Route::get('quotes/{quote}', [Orders\QuoteController::class, 'show'])->name('quotes.show');
        Route::get('quotes/{quote}/edit', [Orders\QuoteController::class, 'edit'])->name('quotes.edit');
        Route::put('quotes/{quote}', [Orders\QuoteController::class, 'update'])->name('quotes.update');
        Route::post('quotes/{quote}/send', [Orders\QuoteController::class, 'send'])->middleware('throttle:20,1')->name('quotes.send');
        Route::post('quotes/{quote}/cancel', [Orders\QuoteController::class, 'cancel'])->name('quotes.cancel');
        Route::post('quotes/{quote}/convert', [Orders\QuoteController::class, 'convert'])->name('quotes.convert');
        Route::get('quote-files/{file}', [Orders\QuoteController::class, 'download'])->whereNumber('file')->middleware('throttle:120,1')->name('quote-files.download');
        Route::delete('quote-files/{file}', [Orders\QuoteController::class, 'removeFile'])->whereNumber('file')->name('quote-files.destroy');

        Route::get('shipping', [Orders\ShipmentController::class, 'index'])->name('shipping.index');
        Route::get('shipping/{shipment}', [Orders\ShipmentController::class, 'edit'])->whereNumber('shipment')->name('shipping.edit');
        Route::put('shipping/{shipment}', [Orders\ShipmentController::class, 'update'])->whereNumber('shipment')->name('shipping.update');

        // Customers, business accounts and reviews (policies check customers.view / customers.manage).
        Route::get('customers', [Customers\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Customers\CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
        Route::patch('customers/{customer}/status', [Customers\CustomerController::class, 'status'])->whereNumber('customer')->name('customers.status');

        // Business accounts (switched off: config/features.php business_accounts).
        Route::middleware('feature:business_accounts')->group(function (): void {
            Route::get('business-accounts', [Customers\BusinessAccountController::class, 'index'])->name('business-accounts.index');
            Route::get('business-accounts/create', [Customers\BusinessAccountController::class, 'create'])->name('business-accounts.create');
            Route::post('business-accounts', [Customers\BusinessAccountController::class, 'store'])->name('business-accounts.store');
            Route::get('business-accounts/{businessAccount}', [Customers\BusinessAccountController::class, 'show'])->whereNumber('businessAccount')->name('business-accounts.show');
            Route::get('business-accounts/{businessAccount}/edit', [Customers\BusinessAccountController::class, 'edit'])->whereNumber('businessAccount')->name('business-accounts.edit');
            Route::put('business-accounts/{businessAccount}', [Customers\BusinessAccountController::class, 'update'])->whereNumber('businessAccount')->name('business-accounts.update');
            Route::delete('business-accounts/{businessAccount}/members/{member}', [Customers\BusinessAccountController::class, 'removeMember'])->whereNumber(['businessAccount', 'member'])->name('business-accounts.members.destroy');
        });

        Route::get('reviews', [Reviews\ReviewController::class, 'index'])->name('reviews.index');
        Route::get('reviews/{review}', [Reviews\ReviewController::class, 'show'])->whereNumber('review')->name('reviews.show');
        Route::post('reviews/{review}/moderate', [Reviews\ReviewController::class, 'moderate'])->whereNumber('review')->name('reviews.moderate');
        Route::post('reviews/{review}/reply', [Reviews\ReviewController::class, 'reply'])->whereNumber('review')->name('reviews.reply');

        Route::get('linguists', [Linguists\LinguistController::class, 'index'])->name('linguists.index');
        Route::get('linguists/{linguist}', [Linguists\LinguistController::class, 'show'])->whereNumber('linguist')->name('linguists.show');
        Route::get('linguists/{linguist}/edit', [Linguists\LinguistController::class, 'edit'])->whereNumber('linguist')->name('linguists.edit');
        Route::put('linguists/{linguist}', [Linguists\LinguistController::class, 'update'])->whereNumber('linguist')->name('linguists.update');
        Route::post('linguists/{linguist}/approve', [Linguists\LinguistController::class, 'approve'])->whereNumber('linguist')->name('linguists.approve');
        Route::post('linguists/{linguist}/suspend', [Linguists\LinguistController::class, 'suspend'])->whereNumber('linguist')->name('linguists.suspend');

        Route::get('linguist-applications', [Linguists\LinguistApplicationController::class, 'index'])->name('linguist-applications.index');
        Route::get('linguist-applications/{application}', [Linguists\LinguistApplicationController::class, 'show'])->name('linguist-applications.show');
        Route::get('linguist-applications/{application}/cv', [Linguists\LinguistApplicationController::class, 'cv'])->middleware('throttle:60,1')->name('linguist-applications.cv');
        Route::post('linguist-applications/{application}/approve', [Linguists\LinguistApplicationController::class, 'approve'])->name('linguist-applications.approve');
        Route::post('linguist-applications/{application}/reject', [Linguists\LinguistApplicationController::class, 'reject'])->name('linguist-applications.reject');

        Route::get('assignments', [Linguists\AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('assignments/create', [Linguists\AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('assignments', [Linguists\AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('assignments/{assignment}', [Linguists\AssignmentController::class, 'show'])->whereNumber('assignment')->name('assignments.show');
        Route::post('assignments/{assignment}/complete', [Linguists\AssignmentController::class, 'complete'])->name('assignments.complete');
        Route::post('assignments/{assignment}/revision', [Linguists\AssignmentController::class, 'revision'])->name('assignments.revision');
        Route::post('assignments/{assignment}/cancel', [Linguists\AssignmentController::class, 'cancel'])->name('assignments.cancel');
        Route::post('assignments/{assignment}/notes', [Linguists\AssignmentController::class, 'note'])->name('assignments.notes');
        Route::post('assignments/{assignment}/files', [Linguists\AssignmentController::class, 'addFiles'])->name('assignments.files');
        Route::get('order-files/{file}', [Linguists\OrderFileController::class, 'download'])->middleware('throttle:120,1')->name('order-files.download');

        Route::get('linguist-payouts', [Linguists\LinguistPayoutController::class, 'index'])->name('linguist-payouts.index');
        Route::get('linguist-payouts/create', [Linguists\LinguistPayoutController::class, 'create'])->name('linguist-payouts.create');
        Route::post('linguist-payouts', [Linguists\LinguistPayoutController::class, 'store'])->name('linguist-payouts.store');
        Route::get('linguist-payouts/{payout}', [Linguists\LinguistPayoutController::class, 'show'])->name('linguist-payouts.show');
        Route::post('linguist-payouts/{payout}/paid', [Linguists\LinguistPayoutController::class, 'paid'])->name('linguist-payouts.paid');
        Route::post('linguist-payouts/{payout}/cancel', [Linguists\LinguistPayoutController::class, 'cancel'])->name('linguist-payouts.cancel');

        // Finance. Each action checks its own policy (payments.view / .refund / .manage, promo_codes.manage).
        Route::resource('promo-codes', Finance\PromoCodeController::class)->except('show');
        Route::get('payments', [Finance\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [Finance\PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/verify', [Finance\PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/refund', [Finance\PaymentController::class, 'refund'])->name('payments.refund');
        Route::get('refunds', [Finance\RefundController::class, 'index'])->name('refunds.index');
        Route::get('refunds/{refund}', [Finance\RefundController::class, 'show'])->name('refunds.show');
        Route::post('refunds/{refund}/approve', [Finance\RefundController::class, 'approve'])->name('refunds.approve');
        Route::post('refunds/{refund}/reject', [Finance\RefundController::class, 'reject'])->name('refunds.reject');
        Route::post('refunds/{refund}/retry', [Finance\RefundController::class, 'retry'])->name('refunds.retry');
        Route::get('invoices', [Finance\InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('invoices/generate', [Finance\InvoiceController::class, 'generate'])->middleware(['feature:business_accounts', 'throttle:10,1'])->name('invoices.generate');
        Route::get('invoices/{invoice}', [Finance\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [Finance\InvoiceController::class, 'pdf'])->middleware('throttle:30,1')->name('invoices.pdf');

        // System -> Settings
        Route::prefix('settings')
            ->name('settings.')
            ->middleware('admin.permission:'.P::SettingsManage->value)
            ->group(function (): void {
                Route::redirect('/', '/admin/settings/general')->name('index');

                foreach ([
                    'general' => Settings\GeneralSettingsController::class,
                    'homepage' => Settings\HomepageSettingsController::class,
                    'pricing' => Settings\PricingSettingsController::class,
                    'mail' => Settings\MailSettingsController::class,
                    'sms' => Settings\SmsSettingsController::class,
                    'tracking' => Settings\TrackingSettingsController::class,
                    'notifications' => Settings\NotificationSettingsController::class,
                    'payments' => Settings\PaymentSettingsController::class,
                ] as $section => $controller) {
                    Route::get($section, [$controller, 'edit'])->name("$section.edit");
                    Route::put($section, [$controller, 'update'])->name("$section.update");
                }

                Route::post('mail/test', [Settings\MailSettingsController::class, 'test'])
                    ->middleware('throttle:settings-test')
                    ->name('mail.test');
                Route::post('sms/test', [Settings\SmsSettingsController::class, 'test'])
                    ->middleware('throttle:settings-test')
                    ->name('sms.test');

                Route::resource('email-templates', Settings\EmailTemplateController::class)
                    ->only(['index', 'edit', 'update'])
                    ->scoped(['email_template' => 'key']);
                Route::post('email-templates/{email_template:key}/restore', [Settings\EmailTemplateController::class, 'restore'])
                    ->name('email-templates.restore');

                // What visitors see on a 401, 403, 404, 500 or 503.
                Route::get('error-pages', [Settings\ErrorPageController::class, 'index'])->name('error-pages.index');
                Route::controller(Settings\ErrorPageController::class)
                    ->whereIn('code', ErrorPageService::codes())
                    ->group(function (): void {
                        Route::get('error-pages/{code}', 'edit')->name('error-pages.edit');
                        Route::put('error-pages/{code}', 'update')->name('error-pages.update');
                    });
            });
    });
});
