<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin area to Super Admins, checked on every request.
 *
 * Checked per request, not once at sign-in, because the session is shared
 * across the whole site. Once school addresses exist the session will be
 * shared across those too, and a check that ran only at sign-in would let
 * anyone already signed in reach this area by typing its address.
 */
class EnsureUserIsSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}
