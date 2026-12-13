<?php

declare(strict_types=1);

use App\Enums\AdminPermission as P;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\Catalog;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\Settings;
use App\Models\Role;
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

    Route::middleware(['auth:admin', 'admin.active'])->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->middleware('admin.permission:'.P::DashboardView->value)->name('dashboard');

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

        // System -> Settings
        Route::prefix('settings')
            ->name('settings.')
            ->middleware('admin.permission:'.P::SettingsManage->value)
            ->group(function (): void {
                Route::redirect('/', '/admin/settings/general')->name('index');

                foreach ([
                    'general' => Settings\GeneralSettingsController::class,
                    'pricing' => Settings\PricingSettingsController::class,
                    'mail' => Settings\MailSettingsController::class,
                    'sms' => Settings\SmsSettingsController::class,
                    'tracking' => Settings\TrackingSettingsController::class,
                    'notifications' => Settings\NotificationSettingsController::class,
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
            });
    });
});
