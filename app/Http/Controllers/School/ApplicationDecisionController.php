<?php

namespace App\Http\Controllers\School;

use App\Admission\DecideApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Admission\DeclineApplicationRequest;
use App\Http\Requests\School\Admission\SendBackApplicationRequest;
use App\Http\Requests\School\Admission\WaitlistApplicationRequest;
use App\Mail\ApplicationApproved;
use App\Mail\ApplicationDeclined;
use App\Mail\ApplicationSentBack;
use App\Mail\ApplicationWaitlisted;
use App\Models\Application;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Approving, declining, sending back for changes and the waiting list, and
 * telling the family each time.
 *
 * The emails go out here, after DecideApplication's transaction has
 * committed, so a family is never told about a change that was then rolled
 * back. Every address sits behind Review applicants.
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

    public function sendBack(SendBackApplicationRequest $request, Application $application, DecideApplication $decider): RedirectResponse
    {
        $application = $decider->sendBack($application, $request->user(), $request->validated('note'));

        Mail::to($application->guardian_email)->send(new ApplicationSentBack($application));

        return redirect()->route('school.applicants.show', $application)
            ->with('status', 'Sent back for changes. The guardian has been emailed your note.');
    }

    public function waitlist(WaitlistApplicationRequest $request, Application $application, DecideApplication $decider): RedirectResponse
    {
        $application = $decider->waitlist($application, $request->user(), $request->validated('note'));

        Mail::to($application->guardian_email)->send(new ApplicationWaitlisted($application));

        return redirect()->route('school.applicants.show', $application)
            ->with('status', 'Put on the waiting list. The guardian has been emailed.');
    }
}
