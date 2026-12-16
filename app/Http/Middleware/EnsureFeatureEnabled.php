<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('feature:business_accounts')
 * A switched-off feature answers 404, as if its routes did not exist (config/features.php).
 */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless((bool) config("features.$feature"), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
