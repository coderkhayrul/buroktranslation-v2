<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a customer whose account was suspended while they were logged in.
 */
class EnsureCustomerIsActive
{
    public const MESSAGE = 'This account has been suspended. Please contact support.';

    public function __construct(private readonly AuthenticationService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user !== null && $user->isSuspended()) {
            $this->auth->logout($request, 'web');

            return redirect()->route('login')->withErrors(['email' => __(self::MESSAGE)]);
        }

        return $next($request);
    }
}
