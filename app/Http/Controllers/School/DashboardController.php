<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Tenancy\CurrentSchool;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A school's landing screen once it has been set up.
 *
 * Empty for now, and unreachable for now: every school is pending setup until
 * the setup work lands, so EnsureSchoolSetupIsComplete sends everyone back to
 * the setup screen before they get here. It exists so that the redirect has
 * somewhere real to be redirecting *from*, which is what makes the holding
 * screen testable rather than merely asserted.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Dashboard', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'logoutUrl' => route('school.logout'),
        ]);
    }
}
