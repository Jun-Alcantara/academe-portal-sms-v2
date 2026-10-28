<?php

namespace App\Http\Controllers\Admission;

use App\Admission\AdmissionForm;
use App\Admission\AdmissionOffer;
use App\Admission\FormRefill;
use App\Admission\RememberedApplication;
use App\Admission\SubmitApplication;
use App\Enums\ApplicationStatus;
use App\Enums\StudentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\UpdateApplicationRequest;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A family changing an application the school sent back, from the status
 * page. No sign-in: the application is the one the parent found there with
 * its reference number and guardian email (see RememberedApplication).
 *
 * The school's own form opens filled in with the earlier answers, and the
 * staff note on top. Only the application's own school year is offered.
 */
class ApplicationUpdateController extends Controller
{
    public function __construct(private readonly RememberedApplication $remembered) {}

    public function edit(Request $request, AdmissionForm $form, AdmissionOffer $offer, FormRefill $refill): Response|RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $application = $this->remembered->find($request, $school, ['schoolYear', 'documents']);

        // Nothing to change: not found yet, no longer sent back, or the year has closed.
        if ($application?->status !== ApplicationStatus::NeedsChanges || ! $application->schoolYear->allowsChanges()) {
            return redirect()->route('school.admission.status');
        }

        return Inertia::render('Admission/Form', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'privacyText' => $school->admission_privacy_text,
            'parentsPickPlan' => $school->admission_parents_pick_plan,
            'groups' => $form->forPage($school),
            'years' => $offer->forUpdate($school, $application->schoolYear),
            'studentCategories' => StudentCategory::options(),
            'preview' => false,
            'submitUrl' => route('school.admission.status.update'),
            'placesUrl' => route('school.admission.places'),
            'documentsUrl' => route('school.admission.documents'),
            'update' => [
                'reference' => $application->reference,
                'note' => $application->staff_note,
                'statusUrl' => route('school.admission.status'),
            ],
            'initial' => [
                'answers' => (object) $refill->answers($application, $form->fields($school)),
                'sizes' => (object) ($application->sizes ?? []),
                'paymentPlanId' => $application->payment_plan_id,
            ],
        ]);
    }

    public function update(UpdateApplicationRequest $request, SubmitApplication $submitter): RedirectResponse
    {
        $fields = $request->shownFields();

        $submitter->resubmit(
            app(CurrentSchool::class)->getOrFail(),
            $request->application(),
            $fields,
            (array) $request->validated('answers'),
            $fields->keys()
                ->mapWithKeys(fn (string $key) => [$key => $request->keptDocumentId($key)])
                ->filter()
                ->all(),
            $request->filled('payment_plan_id') ? (int) $request->validated('payment_plan_id') : null,
            $request->boolean('privacy_accepted'),
            $request->chosenSizes(),
        );

        return redirect()->route('school.admission.status')->with('applicationUpdated', true);
    }
}
