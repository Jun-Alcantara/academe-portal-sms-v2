<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateSectionsRequest;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Setup\SyncSections;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * Step six: the sections under each grade level, for this school year.
 *
 * No adviser is asked for. No teacher has an account until staff invites
 * exist, so there is nobody to pick; advisers are set later, on the sections
 * screen. The column is there and stays empty.
 *
 * This is the one step that can be skipped, because a school that has not decided
 * its sections yet should not be held out of its own system over it.
 */
class SectionsController extends SetupStepController
{
    public function __construct(private readonly SyncSections $sync) {}

    protected function step(): SetupStep
    {
        return SetupStep::Sections;
    }

    public function show(): Response
    {
        $school = $this->school();
        $schoolYear = $school->schoolYears()->firstOrFail();

        return $this->render('Sections', [
            'schoolYearName' => $schoolYear->name,
            'gradeLevels' => GradeLevel::query()->inTeachingOrder()->get()
                ->map(fn (GradeLevel $level) => [
                    'id' => $level->id,
                    'name' => $level->name,
                ]),
            'sections' => $schoolYear->sections()->get()
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'grade_level_id' => $section->grade_level_id,
                    'name' => $section->name,
                ]),
        ]);
    }

    public function update(UpdateSectionsRequest $request): RedirectResponse
    {
        $school = $this->school();

        $this->sync->sync(
            $school,
            $school->schoolYears()->firstOrFail(),
            $request->validated('sections'),
        );

        return $this->continue();
    }
}
