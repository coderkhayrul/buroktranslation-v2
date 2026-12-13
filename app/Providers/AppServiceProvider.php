<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\AdminPermission;
use App\Models\Admin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureAuthorization();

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
        RateLimiter::for('auth-actions', fn (Request $request): Limit => Limit::perMinute(6)->by('auth-actions|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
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
