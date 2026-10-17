<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Holds a school that is still being set up on its setup screen.
 *
 * A school with no school year, no grade levels and no sections has nothing
 * the rest of the system can work on, so every other screen would be an empty
 * shell or an error. Sending people back to one screen that says what is
 * missing is kinder than letting them wander into those.
 *
 * Applied to the school's screens, not to the setup screen itself, which
 * would redirect to itself forever.
 */
class EnsureSchoolSetupIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(CurrentSchool::class)->getOrFail()->status->isPendingSetup()) {
            return redirect()->route('school.setup');
        }

        return $next($request);
    }
}
