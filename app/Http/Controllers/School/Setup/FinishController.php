<?php

namespace App\Http\Controllers\School\Setup;

use App\Admission\ProvisionAdmissionForm;
use App\Enums\SchoolStatus;
use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\Section;
use App\Models\TermSet;
use App\SchoolYears\RecordTermSets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

/**
 * Step seven: look over what was set up, then open the school.
 *
 * Finishing flips two things (the school to active and its first school
 * year to active), and they go together. The middleware that holds everyone
 * on the wizard reads the school's status, so a school flipped on its own
 * would be open for business with no year running.
 */
class FinishController extends SetupStepController
{
    protected function step(): SetupStep
    {
        return SetupStep::Finish;
    }

    public function show(): Response
    {
        $school = $this->school();
        $schoolYear = $school->schoolYears()->with('terms.term.termSet')->firstOrFail();

        return $this->render('Finish', [
            'summary' => [
                'termSets' => $school->termSets()->with('terms')->get()
                    ->map(fn (TermSet $termSet) => [
                        'name' => $termSet->name,
                        'terms' => $termSet->terms->pluck('name')->all(),
                    ]),

                'categories' => $school->levelCategories()->with(['gradeLevels', 'termSet'])->get()
                    ->map(fn (LevelCategory $category) => [
                        'name' => $category->name,
                        'termSet' => $category->termSet?->name,
                        'gradeLevels' => $category->gradeLevels->pluck('name')->all(),
                    ]),

                'schoolYear' => [
                    'name' => $schoolYear->name,
                    'starts_on' => $schoolYear->starts_on->toFormattedDateString(),
                    'ends_on' => $schoolYear->ends_on->toFormattedDateString(),
                    // The same dates as YYYY-MM-DD, for the timeline drawn from them.
                    'startsOnDate' => $schoolYear->starts_on->toDateString(),
                    'endsOnDate' => $schoolYear->ends_on->toDateString(),
                    'terms' => $schoolYear->terms->map(fn ($term) => [
                        'name' => $term->term->name,
                        'termSet' => $term->term->termSet->name,
                        'starts_on' => $term->starts_on->toFormattedDateString(),
                        'ends_on' => $term->ends_on->toFormattedDateString(),
                        'startsOnDate' => $term->starts_on->toDateString(),
                        'endsOnDate' => $term->ends_on->toDateString(),
                    ]),
                ],

                /*
                 * Grouped by grade level in teaching order, so the summary
                 * reads the way the school thinks rather than the way the
                 * rows happen to be stored.
                 */
                'sections' => GradeLevel::query()->inTeachingOrder()->with('sections')->get()
                    ->filter(fn (GradeLevel $level) => $level->sections->isNotEmpty())
                    ->map(fn (GradeLevel $level) => [
                        'gradeLevel' => $level->name,
                        'names' => $level->sections->map(fn (Section $section) => $section->name)->all(),
                    ])->values(),
            ],

            // Where each part of the summary is changed, so a mistake spotted
            // here is one click from being put right.
            'editUrls' => [
                'termSets' => route('school.setup.term_sets'),
                'gradeLevels' => route('school.setup.grade_levels'),
                'schoolYear' => route('school.setup.school_year'),
                'sections' => route('school.setup.sections'),
            ],
        ]);
    }

    public function store(RecordTermSets $recorder, ProvisionAdmissionForm $admissionForm): RedirectResponse
    {
        $school = $this->school();

        DB::transaction(function () use ($school, $recorder, $admissionForm) {
            $schoolYear = $school->schoolYears()->firstOrFail();
            $schoolYear->update(['status' => SchoolYearStatus::Active]);

            // The first year starts here, so this is where it keeps its terms.
            $recorder->record($school, $schoolYear);

            $school->update([
                'status' => SchoolStatus::Active,
                'setup_step' => SetupStep::Finish,
            ]);

            // Every school starts with the default admission form, ready to change.
            $admissionForm->provision($school);
        });

        return redirect()->route('school.dashboard')
            ->with('status', "{$school->name} is now open. Welcome.");
    }
}
