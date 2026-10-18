<?php

namespace App\Http\Middleware;

use App\Enums\SetupStep;
use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a school admin to the part of setup they have actually reached.
 *
 * Two things are refused here. A step further on than the one being worked on,
 * because typing your way to the school year before any grade levels exist would
 * reach a screen with nothing to fill in and a save that could not succeed.
 * And any step at all once setup is finished: the wizard is a one-time thing,
 * and a school that is already open has no business being walked through
 * opening.
 *
 * Steps already completed stay open, so going back to correct a typo works.
 *
 * The step is named by the route rather than worked out from the request, so
 * the rule is declared where the route is and cannot drift from it.
 */
class EnsureSetupStepIsOpen
{
    public function handle(Request $request, Closure $next, string $step): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        if (! $school->status->isPendingSetup()) {
            return redirect()->route('school.dashboard');
        }

        if (! $school->canOpenSetupStep(SetupStep::from($step))) {
            return redirect()->route('school.setup');
        }

        return $next($request);
    }
}
