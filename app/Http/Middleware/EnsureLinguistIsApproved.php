<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\LinguistStatus;
use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pending linguists only see their status page; suspended ones are signed out.
 */
class EnsureLinguistIsApproved
{
    public function __construct(private readonly AuthenticationService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $linguist = $request->user('linguist');

        if ($linguist === null) {
            return $next($request);
        }

        if ($linguist->status === LinguistStatus::Suspended) {
            $this->auth->logout($request, 'linguist');

            return redirect()->route('linguist.login')
                ->withErrors(['email' => __('Your linguist account is suspended. Contact support for details.')]);
        }

        if ($linguist->status === LinguistStatus::Pending) {
            return redirect()->route('linguist.pending');
        }

        return $next($request);
    }
}
