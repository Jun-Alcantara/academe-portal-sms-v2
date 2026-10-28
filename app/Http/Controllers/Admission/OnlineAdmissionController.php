<?php

namespace App\Http\Controllers\Admission;

use App\Admission\AdmissionForm;
use App\Admission\AdmissionOffer;
use App\Admission\SubmitApplication;
use App\Enums\StudentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\SubmitApplicationRequest;
use App\Mail\ApplicationReceived;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public admission form, on the school's own address. No sign-in.
 *
 * Everything the page offers comes from the school whose address this is:
 * its own form, its open years, and only the grade levels and plans that
 * are complete. An application lands with the same school, because the
 * school is read from the address and never from what was sent.
 */
class OnlineAdmissionController extends Controller
{
    public function __construct(
        private readonly AdmissionForm $form,
        private readonly AdmissionOffer $offer,
    ) {}

    public function show(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('Admission/Form', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'privacyText' => $school->admission_privacy_text,
            'parentsPickPlan' => $school->admission_parents_pick_plan,
            'groups' => $this->form->forPage($school),
            'years' => $this->offer->forPage($school),
            'studentCategories' => StudentCategory::options(),
            'preview' => false,
            'submitUrl' => route('school.admission.submit'),
            'placesUrl' => route('school.admission.places'),
            'documentsUrl' => route('school.admission.documents'),
        ]);
    }

    public function store(SubmitApplicationRequest $request, SubmitApplication $submitter): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        $application = $submitter->submit(
            $school,
            $request->shownFields(),
            (array) $request->validated('answers'),
            $request->filled('payment_plan_id') ? (int) $request->validated('payment_plan_id') : null,
            $request->boolean('privacy_accepted'),
            $request->chosenSizes(),
        );

        $request->countSent();

        Mail::to($application->guardian_email)->send(new ApplicationReceived($application));

        // Carried to the next page only, so the reference is never in an address someone could share.
        return redirect()->route('school.admission.received')->with('application', [
            'reference' => $application->reference,
            'studentName' => $application->studentName(),
            'guardianEmail' => $application->guardian_email,
            'schoolYearName' => $application->schoolYear->name,
        ]);
    }

    public function received(Request $request): Response|RedirectResponse
    {
        $application = $request->session()->get('application');

        // Opened again later, or typed in: there is nothing to show, so start over.
        if (! is_array($application)) {
            return redirect()->route('school.admission');
        }

        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('Admission/Received', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'application' => $application,
            'statusUrl' => route('school.admission.status'),
        ]);
    }
}
