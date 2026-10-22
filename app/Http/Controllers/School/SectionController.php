<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\Setup\UpdateSectionsRequest;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Setup\SyncSections;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sections of the school year currently running.
 *
 * Setup lets this step be skipped, so without this screen a school that
 * skipped it would have no way to ever add one. It is the same job as the
 * setup step and shares its writing, so the two cannot drift apart.
 *
 * Advisers are not set here yet. That waits for staff accounts.
 */
class SectionController extends Controller
{
    public function __construct(private readonly SyncSections $sync) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $school->activeSchoolYear;

        return Inertia::render('School/Sections', [
            'schoolYearName' => $schoolYear?->name,
            /*
             * Only levels in use are offered. A section under an archived
             * level is not drawn, so it is not posted back, and the writer
             * leaves it alone rather than removing it as missing.
             */
            'gradeLevels' => GradeLevel::query()->inUse()->inTeachingOrder()->get()
                ->map(fn (GradeLevel $level) => [
                    'id' => $level->id,
                    'name' => $level->name,
                ]),
            'sections' => $schoolYear === null ? [] : $schoolYear->sections()->get()
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'grade_level_id' => $section->grade_level_id,
                    'name' => $section->name,
                ]),
            'submitUrl' => route('school.sections.update'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function update(UpdateSectionsRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        $this->sync->sync(
            $school,
            $school->activeSchoolYear()->firstOrFail(),
            $request->validated('sections'),
        );

        return back()->with('status', 'Your sections have been saved.');
    }
}
