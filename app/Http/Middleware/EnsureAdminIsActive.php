<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out an admin whose account was deactivated while they were logged in.
 */
class EnsureAdminIsActive
{
    public function __construct(private readonly AuthenticationService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin !== null && ! $admin->is_active) {
            $this->auth->logout($request, 'admin');

            return redirect()->route('admin.login')
                ->withErrors(['email' => __('This account has been deactivated. Contact a Super Admin.')]);
        }

        return $next($request);
    }
}
