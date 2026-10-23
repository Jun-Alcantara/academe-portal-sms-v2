<?php

namespace App\Http\Controllers\Admission;

use App\Admission\AdmissionForm;
use App\Admission\AdmissionOffer;
use App\Enums\StudentCategory;
use App\Http\Controllers\Controller;
use App\Models\AdmissionFormDraft;
use App\Tenancy\CurrentSchool;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A draft of the admission form, as a parent would see it, with sending
 * switched off.
 *
 * Reached only by the draft's own link, on the school's own address. It
 * reads the draft and nothing else, so the live form is never touched, and
 * the link stops working once the draft is saved or discarded.
 */
class PreviewController extends Controller
{
    public function __invoke(string $token, AdmissionOffer $offer): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        // Through the school, so another school's draft is never found here.
        $draft = AdmissionFormDraft::query()->where('preview_token', $token)->firstOrFail();

        return Inertia::render('Admission/Form', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'privacyText' => $school->admission_privacy_text,
            'parentsPickPlan' => $school->admission_parents_pick_plan,
            'groups' => AdmissionForm::pageFrom($draft->definition),
            // With admission off everywhere, the years being prepared, so there is still a form to look at.
            'years' => $offer->forPreview($school),
            'studentCategories' => StudentCategory::options(),
            'preview' => true,
            'submitUrl' => null,
            'placesUrl' => route('school.admission.places'),
            // A preview takes no documents: nothing from it is ever sent.
            'documentsUrl' => null,
        ]);
    }
}
