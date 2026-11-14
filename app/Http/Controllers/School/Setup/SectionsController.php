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
            'sections' => $schoolYear->sections()->orderBy('id')->get()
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
        $schoolYear = $school->schoolYears()->firstOrFail();

        $this->sync->sync($school, $schoolYear, $request->validated('sections'));

        $this->rememberSkip($request->boolean('skipped') && ! $schoolYear->sections()->exists());

        return $this->continue();
    }

    /**
     * Record whether the school left setup without any sections because it
     * chose to skip them, which is what puts "Add sections and pick
     * advisers" on the School Admin's Getting started list.
     *
     * Asked of the year as it stands after the save, not of the button
     * alone: Skip keeps whatever was saved before, so a school that skips
     * with sections already in place has nothing to be reminded of. Every
     * save of the step answers again, so going back and adding sections
     * takes the reminder away.
     */
    private function rememberSkip(bool $skipped): void
    {
        $this->school()->update(['sections_skipped_at' => $skipped ? now() : null]);
    }
}
