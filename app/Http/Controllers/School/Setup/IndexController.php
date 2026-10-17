<?php

namespace App\Http\Controllers\School\Setup;

use App\Http\Controllers\Controller;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;

/**
 * The way into setup: sends the admin to the step they are up to.
 *
 * Every other screen in a school that is still being set up redirects here,
 * so this is the one address that always knows where someone should be.
 */
class IndexController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        if (! $school->status->isPendingSetup()) {
            return redirect()->route('school.dashboard');
        }

        return redirect()->route('school.setup.'.$school->currentSetupStep()->value);
    }
}
