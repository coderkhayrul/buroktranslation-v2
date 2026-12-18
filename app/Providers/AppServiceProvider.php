<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\Setting;
use App\Services\Content\ErrorPageService;
use App\Services\Settings\RuntimeConfigLoader;
use App\Services\Settings\SettingService;
use App\Services\Sms\SmsManager;
use App\View\Composers\ErrorPageComposer;
use App\View\Composers\SiteSettingsComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request/worker so settings are read from cache at most once.
        $this->app->singleton(SettingService::class);
        $this->app->singleton(SmsManager::class);
        $this->app->singleton(\App\Services\Payments\PaymentGatewayManager::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureAuthorization();
        $this->configureSettings();
        $this->configureAdminSidebar();

        // @feature('business_accounts') ... @endfeature: markup for a switched-off feature (config/features.php).
        Blade::if('feature', fn (string $feature): bool => (bool) config("features.$feature"));

        // Customer password rules (match the hints on the register and reset forms).
        Password::defaults(fn (): Password => Password::min(8)->mixedCase()->numbers());
    }

    private function configureRateLimiting(): void
    {
        // Login: per account+IP, plus a wider per-IP cap against credential stuffing.
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login|'.$request->path().'|'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('login-ip|'.$request->ip()),
        ]);

        // Forgot and reset password forms.
        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(3)->by('pw|'.$request->path().'|'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(10)->by('pw-ip|'.$request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(10)->by('register|'.$request->ip()));

        // Resend verification email and confirm password.
        // Quote calculator: generous for live updates, tighter when a promo code is tried (stops guessing codes).
        RateLimiter::for('quote', fn (Request $request): array => array_filter([
            Limit::perMinute(60)->by('quote|'.$request->ip()),
            $request->filled('promo_code') ? Limit::perMinute(10)->by('quote-promo|'.$request->ip()) : null,
        ]));

        // Document analysis reads whole files: 30 a minute per visitor (an order has up to 10 files).
        RateLimiter::for('document-analysis', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('documents|'.match (true) {
                $request->user() !== null => 'user:'.$request->user()->getAuthIdentifier(),
                $request->user('admin') !== null => 'admin:'.$request->user('admin')->getAuthIdentifier(),
                default => 'ip:'.$request->ip(),
            }));

        // Payment webhooks: generous, but stops floods of fake (unsigned) events.
        RateLimiter::for('payment-webhooks', fn (Request $request): Limit => Limit::perMinute(120)->by('webhooks|'.$request->ip()));

        // Linguist applications: a person applies once; this stops floods of uploads.
        RateLimiter::for('linguist-applications', fn (Request $request): Limit => Limit::perHour(5)->by('apply|'.$request->ip()));

        // Placing orders and accepting quotes: uploads and a payment start each time.
        RateLimiter::for('orders', fn (Request $request): Limit => Limit::perHour(15)->by('orders|'.$request->ip()));

        // Order lookup on the tracking page: an order number + email pair can't be guessed in bulk.
        RateLimiter::for('order-tracking', fn (Request $request): array => [
            Limit::perMinute(10)->by('track|'.$request->ip()),
            Limit::perHour(60)->by('track-hour|'.$request->ip()),
        ]);

        // Changes from the tracking page (add files, notification choices).
        RateLimiter::for('order-tracking-actions', fn (Request $request): Limit => Limit::perMinute(20)->by('track-act|'.$request->ip()));

        // "Send test email / SMS" in System -> Settings.
        RateLimiter::for('settings-test', fn (Request $request): Limit => Limit::perMinute(5)->by('settings-test|'.($request->user('admin')?->getAuthIdentifier() ?? $request->ip())));

        // Website contact form: a few messages an hour per visitor.
        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinute(3)->by('contact|'.$request->ip()),
            Limit::perHour(10)->by('contact-hour|'.$request->ip()),
        ]);

        // Footer newsletter sign-ups.
        RateLimiter::for('newsletter', fn (Request $request): Limit => Limit::perMinute(5)->by('newsletter|'.$request->ip()));

        RateLimiter::for('auth-actions', fn (Request $request): Limit => Limit::perMinute(6)->by('auth-actions|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    /** Admin sidebar: refund requests waiting for a decision (badge on Finance -> Refunds). */
    private function configureAdminSidebar(): void
    {
        // Topbar bell: the signed-in admin's latest notifications and exact unread count (admin.js refreshes it).
        View::composer('partials.admin.topbar', function (\Illuminate\View\View $view): void {
            $admin = auth('admin')->user();
            $feed = $admin ? app(\App\Services\Admin\AdminNotificationService::class)->feed($admin) : ['unread' => 0, 'items' => collect()];
            $view->with('notifUnread', $feed['unread']);
            $view->with('notifItems', \App\Http\Resources\AdminNotificationResource::collection($feed['items'])->resolve(request()));
            // Topbar "Create" menu: only the create pages this admin may open.
            $view->with('createGroups', app(\App\Services\Admin\AdminCreateMenuService::class)->groupsFor($admin));
        });

        View::composer('partials.admin.sidebar', function (\Illuminate\View\View $view): void {
            $admin = auth('admin')->user();
            $view->with('nav', new \App\Support\AdminNav(request())); // active links and open dropdowns
            $view->with('pendingReviews', $admin?->can(\App\Enums\AdminPermission::CustomersView->value)
                ? \App\Models\Review::query()->where('status', \App\Enums\ReviewStatus::Pending->value)->count()
                : 0);
            $view->with('openRefunds', $admin?->can(\App\Enums\AdminPermission::PaymentsView->value)
                ? app(\App\Services\Payments\PaymentListService::class)->openRefundRequests()
                : 0);
            $view->with('pendingApplications', $admin?->can(\App\Enums\AdminPermission::LinguistsView->value)
                ? app(\App\Services\Linguist\LinguistApplicationService::class)->pendingCount()
                : 0);
            $view->with('openTickets', $admin?->can(\App\Enums\AdminPermission::SupportView->value)
                ? app(\App\Services\Support\TicketService::class)->openCount()
                : 0);
            $view->with('newMessages', $admin?->can(\App\Enums\AdminPermission::SupportView->value)
                ? app(\App\Services\Support\ContactMessageService::class)->newCount()
                : 0);
            $view->with('orderCounts', $admin?->can(\App\Enums\AdminPermission::OrdersView->value)
                ? app(\App\Services\Orders\OrderService::class)->sidebarCounts()
                : ['open' => 0, 'unassigned' => 0, 'due_today' => 0, 'to_ship' => 0]);
            $view->with('storage', $admin ? app(\App\Services\Admin\StorageUsageService::class)->summary() : null);
        });
    }

    private function configureSettings(): void
    {
        // Saved mail settings apply when mail is first used, not on every request.
        $this->app->afterResolving('mail.manager', function (): void {
            $this->app->make(RuntimeConfigLoader::class)->applyMail();
        });

        // Site name, contact details, SEO and tracking for the page layouts and their partials.
        View::composer(['layouts.frontend', 'layouts.admin', 'layouts.panel-auth', 'layouts.linguist', 'pages.*'], SiteSettingsComposer::class);

        // 401, 403, 404, 500 and 503 pages. They keep their own copy of the support contacts, so refresh it with them.
        View::composer(ErrorPageComposer::views(), ErrorPageComposer::class);
        Setting::saved(function (Setting $setting): void {
            if ($setting->group === 'general') {
                $this->app->make(ErrorPageService::class)->flush();
            }
        });

        // Linguist portal sidebar: number of offers waiting for an answer.
        View::composer('partials.linguist.sidebar', function (\Illuminate\View\View $view): void {
            $linguist = auth('linguist')->user();
            $view->with('offeredCount', $linguist
                ? \App\Models\Assignment::query()->where('linguist_id', $linguist->id)->where('status', \App\Enums\AssignmentStatus::Offered->value)->count()
                : 0);
        });
    }

    private function configureAuthorization(): void
    {
        // Every AdminPermission is a Gate ability for admins: can('admins.manage'), @can('roles.manage').
        // Abilities typed to Admin return false for customers and linguists.
        foreach (AdminPermission::cases() as $permission) {
            Gate::define($permission->value, fn (Admin $admin): bool => $admin->hasPermission($permission));
        }
    }
}
