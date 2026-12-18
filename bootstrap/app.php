<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAdminHasPermission;
use App\Http\Middleware\EnsureAdminHasRole;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\EnsureLinguistIsApproved;
use App\Support\IncidentReference;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/admin.php'));
            Route::middleware('web')->group(base_path('routes/linguist.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.active' => EnsureAdminIsActive::class,
            'admin.role' => EnsureAdminHasRole::class,
            'admin.permission' => EnsureAdminHasPermission::class,
            'linguist.approved' => EnsureLinguistIsApproved::class,
            'customer.active' => \App\Http\Middleware\EnsureCustomerIsActive::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'admin.timezone' => \App\Http\Middleware\ApplyAdminTimezone::class,
        ]);

        // Payment gateways post webhooks without a CSRF token; each driver verifies its signature instead.
        $middleware->validateCsrfTokens(except: ['webhooks/payments/*']);

        // Each portal sends guests to its own login page.
        $middleware->redirectGuestsTo(fn (Request $request): string => match (true) {
            $request->is('admin', 'admin/*') => route('admin.login'),
            $request->is('linguist', 'linguist/*') => route('linguist.login'),
            default => route('login'),
        });

        // Signed-in users hitting a guest page go to their own portal.
        $middleware->redirectUsersTo(fn (Request $request): string => match (true) {
            $request->is('admin', 'admin/*') => route('admin.dashboard'),
            $request->is('linguist', 'linguist/*') => route('linguist.dashboard'),
            default => route('account.dashboard'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // The reference shown on the 500 page, next to the exception in the log.
        $exceptions->context(fn (): array => app()->runningInConsole() && ! app()->runningUnitTests()
            ? []
            : ['incident_reference' => IncidentReference::for(request())]);

        // Rate-limited auth forms: show the message on the form instead of a bare 429 page.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || ! $request->isMethod('post')) {
                return null;
            }

            $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Too many attempts. Please try again in :seconds seconds.', ['seconds' => $seconds])])
                ->setStatusCode(303);
        });
    })->create();
