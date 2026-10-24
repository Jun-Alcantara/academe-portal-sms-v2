<?php

namespace App\Http\Controllers\School;

use App\Admission\DecideApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Admission\DeclineApplicationRequest;
use App\Mail\ApplicationApproved;
use App\Mail\ApplicationDeclined;
use App\Models\Application;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Approving or declining an application, and telling the family.
 *
 * The emails go out here, after DecideApplication's transaction has
 * committed, so a family is never told about a decision that was then
 * rolled back. Both addresses sit behind Review applicants.
 */
class ApplicationDecisionController extends Controller
{
    public function approve(Request $request, Application $application, DecideApplication $decider): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        ['student' => $student, 'inviteToken' => $token] = $decider->approve($school, $application, $request->user());

        $application->refresh();

        Mail::to($application->guardian_email)->send(new ApplicationApproved($application, $student, $token));

        return redirect()->route('school.applicants.show', $application)
            ->with('status', "Approved. {$student->fullName()} is now student {$student->student_number}, and the guardian has been emailed.");
    }

    public function decline(DeclineApplicationRequest $request, Application $application, DecideApplication $decider): RedirectResponse
    {
        $application = $decider->decline($application, $request->user(), $request->validated('reason'));

        Mail::to($application->guardian_email)->send(new ApplicationDeclined($application));

        return redirect()->route('school.applicants.show', $application)
            ->with('status', 'Declined. The guardian has been emailed the reason.');
    }
}
