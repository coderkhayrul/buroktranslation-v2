<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Dates in the admin panel show in the signed-in admin's own timezone (Account settings), else the site's. */
class ApplyAdminTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['app.site_display_timezone' => config('app.display_timezone', 'UTC')]);

        if ($timezone = $request->user('admin')?->timezone) {
            config(['app.display_timezone' => $timezone]);
        }

        return $next($request);
    }
}
