<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('admin.permission:admins.view')
 * Several permissions mean the admin must hold all of them.
 */
class EnsureAdminHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $admin = $request->user('admin');

        abort_if($admin === null, Response::HTTP_FORBIDDEN);

        foreach ($permissions as $permission) {
            abort_unless($admin->hasPermission($permission), Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
