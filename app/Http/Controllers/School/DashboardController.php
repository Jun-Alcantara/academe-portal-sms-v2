<?php

namespace App\Http\Controllers\School;

use App\Dashboard\GettingStarted;
use App\Http\Controllers\Controller;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A school's landing screen once it has been set up.
 *
 * Everyone at the school lands here after signing in. A School Admin also
 * sees the "Getting started" list of what is left to set up (see
 * GettingStarted); everyone else gets null in its place and sees the plain
 * welcome.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, GettingStarted $gettingStarted): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Dashboard', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'logoutUrl' => route('school.logout'),
            'gettingStarted' => $gettingStarted->for($school, $request->user()),
        ]);
    }
}
