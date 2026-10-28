<?php

namespace App\Http\Controllers\Admission;

use App\Enums\ApplicantStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\CheckApplicationStatusRequest;
use App\Models\Application;
use App\Models\School;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public page where a parent checks an application with its reference
 * number and guardian email. No sign-in.
 *
 * A match is remembered in the session, by its id and per school, so the
 * reference never sits in an address someone could share. Every visit reads
 * the application again: nothing about where it stands is kept from the
 * moment it was found, so a decision shows the next time the page opens.
 *
 * The school is always the one whose address this is. Production shares one
 * session across every school's address, so what was found is remembered
 * per school, and looked up again only inside this school's applications.
 */
class ApplicationStatusController extends Controller
{
    public function show(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $application = $this->remembered($request, $school);

        return Inertia::render('Admission/Status', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'application' => $application === null ? null : $this->forParent($school, $application),
            // In this school's own format, so the parent knows what to look for in the email.
            'referenceExample' => sprintf('%s-A%d-00042', $school->prefix, now()->year),
            'checkUrl' => route('school.admission.status.check'),
            'forgetUrl' => route('school.admission.status.forget'),
            'formUrl' => route('school.admission'),
        ]);
    }

    public function check(CheckApplicationStatusRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        $application = $school->applications()
            ->where('reference', $request->reference())
            ->whereRaw('lower(guardian_email) = ?', [$request->email()])
            ->first();

        if ($application === null) {
            throw ValidationException::withMessages([
                CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::NOT_FOUND,
            ]);
        }

        $request->session()->put($this->key($school), $application->id);

        return redirect()->route('school.admission.status');
    }

    /** "Check another application": back to an empty form. */
    public function forget(Request $request): RedirectResponse
    {
        $request->session()->forget($this->key(app(CurrentSchool::class)->getOrFail()));

        return redirect()->route('school.admission.status');
    }

    private function remembered(Request $request, School $school): ?Application
    {
        $id = $request->session()->get($this->key($school));

        return $id === null ? null : $school->applications()
            ->with(['schoolYear', 'gradeLevel', 'student.years'])
            ->find($id);
    }

    private function key(School $school): string
    {
        return "admission_status.{$school->id}";
    }

    /**
     * Where it stands, in the parent's words, and the four things the
     * parent is shown. Nothing else from the application leaves here.
     *
     * @return array{reference: string, studentName: string, schoolYear: string, gradeLevel: string, status: string, tone: string, message: string, note: string|null, noteTitle: string|null}
     */
    private function forParent(School $school, Application $application): array
    {
        $stage = $application->stage();

        [$status, $message, $noteTitle, $note] = match ($stage) {
            ApplicantStage::Waiting => ['Submitted', "{$school->name} received the application and is reviewing it. Check back here for the result.", null, null],
            ApplicantStage::Approved => ['Approved', 'The application was approved.', 'Next steps', $school->admissionNextSteps()],
            ApplicantStage::Enrolled => ['Enrolled', "{$application->studentName()} is enrolled in {$application->schoolYear->name}.", null, null],
            ApplicantStage::Declined => ['Declined', 'The application was declined.', 'Reason from the school', $application->decline_reason],
        };

        return [
            'reference' => $application->reference,
            'studentName' => $application->studentName(),
            'schoolYear' => $application->schoolYear->name,
            'gradeLevel' => $application->gradeLevel->name,
            'status' => $status,
            'tone' => $stage->tone(),
            'message' => $message,
            'noteTitle' => $noteTitle,
            'note' => $note,
        ];
    }
}
