<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SchoolStatus;
use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\Section;
use App\Models\TermSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

/**
 * Step seven: look over what was set up, then open the school.
 *
 * Finishing flips two things — the school to active and its first school
 * year to active — and they go together. The middleware that holds everyone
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
        $schoolYear = $school->schoolYears()->with('terms.term')->firstOrFail();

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
                    'terms' => $schoolYear->terms->map(fn ($term) => [
                        'name' => $term->term->name,
                        'starts_on' => $term->starts_on->toFormattedDateString(),
                        'ends_on' => $term->ends_on->toFormattedDateString(),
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
        ]);
    }

    public function store(): RedirectResponse
    {
        $school = $this->school();

        DB::transaction(function () use ($school) {
            $school->schoolYears()->firstOrFail()->update(['status' => SchoolYearStatus::Active]);

            $school->update([
                'status' => SchoolStatus::Active,
                'setup_step' => SetupStep::Finish,
            ]);
        });

        return redirect()->route('school.dashboard')
            ->with('status', "{$school->name} is now open. Welcome.");
    }
}
