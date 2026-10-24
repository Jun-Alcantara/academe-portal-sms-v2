<?php

namespace App\Http\Controllers\School;

use App\Admission\AdmissionForm;
use App\Admission\FormPicture;
use App\Admission\SaveAdmissionForm;
use App\Enums\StudentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Admission\SaveAdmissionFormRequest;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The admission form builder: one form per school, changed here.
 *
 * Save puts the changes live straight away. Save as draft keeps them aside
 * without touching the live form, with a preview link of their own; the
 * builder then opens on the draft until it is saved or discarded. There is
 * one draft at a time.
 */
class AdmissionFormController extends Controller
{
    public function __construct(
        private readonly AdmissionForm $form,
        private readonly FormPicture $picture,
    ) {}

    public function edit(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $live = $this->form->picture($school);
        $draft = $school->admissionFormDraft()->with('savedBy')->first();

        return Inertia::render('School/Admission/FormBuilder', [
            // The draft when there is one, so the admin picks up where they left off.
            'groups' => $draft === null ? $live : AdmissionForm::withLiveGroups($draft->definition, $live),
            'version' => $this->picture->version($school),
            'draft' => $draft === null ? null : [
                'savedAt' => $draft->updated_at->toIso8601String(),
                'savedBy' => $draft->savedBy?->name,
                'previewUrl' => $school->url("online-admission/preview/{$draft->preview_token}"),
            ],
            'addableTypes' => FormPicture::ADDABLE_TYPES,
            'studentCategories' => StudentCategory::options(),
            'liveFormUrl' => $school->url('online-admission'),
            'placesUrl' => route('school.admission.places'),
            'settingsUrl' => route('school.admission.settings'),
            'saveUrl' => route('school.admission.form.save'),
            'draftUrl' => route('school.admission.form.draft'),
            'discardUrl' => route('school.admission.form.discard'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function save(SaveAdmissionFormRequest $request, SaveAdmissionForm $saver): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        $saver->save($school, $this->picture->tidy($school, $request->validated('groups')));

        return back()->with('status', 'Your admission form has been saved. Parents see the changes now.');
    }

    public function saveDraft(SaveAdmissionFormRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $definition = $this->picture->tidy($school, $request->validated('groups'));

        $draft = $school->admissionFormDraft()->first();

        if ($draft === null) {
            $school->admissionFormDraft()->create([
                'definition' => $definition,
                // Kept for the draft's life, so a link already shared keeps working.
                'preview_token' => Str::random(40),
                'saved_by' => $request->user()->id,
            ]);
        } else {
            $draft->update(['definition' => $definition, 'saved_by' => $request->user()->id]);
            $draft->touch();
        }

        return back()->with('status', 'Your draft has been saved. Parents still see the form as it was.');
    }

    public function discard(Request $request): RedirectResponse
    {
        app(CurrentSchool::class)->getOrFail()->admissionFormDraft()->delete();

        return back()->with('status', 'The draft has been discarded. This is the form parents see.');
    }
}
