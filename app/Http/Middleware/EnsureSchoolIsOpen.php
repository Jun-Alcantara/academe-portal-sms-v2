<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a school's public pages dark until the school has finished setup.
 *
 * EnsureSchoolSetupIsComplete does this for signed-in staff, by sending them
 * to the wizard. A visitor has no wizard to go to, so for them a school that
 * is not open yet simply has no such page.
 */
class EnsureSchoolIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app(CurrentSchool::class)->getOrFail()->status->isPendingSetup(), 404);

        return $next($request);
    }
}
