<?php

namespace App\Http\Controllers\School;

use App\Admission\PaymentStructure;
use App\Admission\SwitchAdmission;
use App\Enums\SchoolYearStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Admission\SaveAdmissionSettingsRequest;
use App\Models\School;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admission, from the school's side: which school years take
 * applications, and the school's settings for the form.
 *
 * Each year that is not closed is listed with a switch. Beside it is what
 * that year is still missing, the same list whether admission is off
 * (it is what stops it opening) or already on (it is what is left off the
 * form until fixed).
 */
class AdmissionController extends Controller
{
    public function __construct(private readonly PaymentStructure $structure) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Admission/Index', [
            'years' => $school->schoolYears()
                ->where('status', '!=', SchoolYearStatus::Closed)
                ->orderBy('starts_on')
                ->get()
                ->map(fn (SchoolYear $year) => [
                    'id' => $year->id,
                    'name' => $year->name,
                    'statusLabel' => $year->status->label(),
                    'open' => $year->admission_open,
                    'missing' => $this->structure->missing($school, $year),
                    'switchUrl' => route('school.admission.settings.year', $year),
                ])
                ->values(),
            'settings' => [
                'privacyText' => $school->admission_privacy_text ?? '',
                'parentsPickPlan' => $school->admission_parents_pick_plan,
                // The standard text until the school writes its own, so there is always something to edit.
                'nextSteps' => $school->admissionNextSteps(),
            ],
            'formUrl' => $school->url('online-admission'),
            'builderUrl' => route('school.admission.form'),
            'hasDraft' => $school->admissionFormDraft()->exists(),
            'saveUrl' => route('school.admission.settings.save'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function save(SaveAdmissionSettingsRequest $request): RedirectResponse
    {
        $privacyText = trim((string) $request->validated('privacy_text'));
        $nextSteps = trim((string) $request->validated('next_steps'));

        app(CurrentSchool::class)->getOrFail()->update([
            'admission_privacy_text' => $privacyText === '' ? null : $privacyText,
            'admission_parents_pick_plan' => $request->boolean('parents_pick_plan'),
            // Emptied, or left as the standard text: the standard text follows any later change to it.
            'admission_next_steps' => in_array($nextSteps, ['', School::DEFAULT_ADMISSION_NEXT_STEPS], true) ? null : $nextSteps,
        ]);

        return back()->with('status', 'Your admission settings have been saved.');
    }

    public function switch(Request $request, SchoolYear $schoolYear, SwitchAdmission $switcher): RedirectResponse
    {
        $request->validate(['open' => ['required', 'boolean']]);
        $open = $request->boolean('open');

        $switcher->switch(app(CurrentSchool::class)->getOrFail(), $schoolYear, $open);

        return back()->with('status', $open
            ? "Admission for {$schoolYear->name} is now open."
            : "Admission for {$schoolYear->name} is now closed.");
    }
}
