<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a school's screens to the people who work at that school.
 *
 * Checked on every request, never once at sign-in. In production one session
 * cookie covers every subdomain, so being signed in is no evidence of
 * belonging anywhere in particular: without this, a staff member could sign
 * in at their own school, type another school's address, and walk in.
 *
 * The Super Admin is refused here too. They reach a school through "open this
 * school" from their own area, which is its own piece of work, and which will
 * record what they did in the school's history. Letting them in silently by
 * typing an address would leave no such trace.
 */
class EnsureUserBelongsToSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        abort_if(! $request->user()?->belongsToSchool($school), 403);

        return $next($request);
    }
}
