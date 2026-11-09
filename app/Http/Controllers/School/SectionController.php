<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\SaveSectionsRequest;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\SchoolYears\ShownSchoolYear;
use App\Sections\AdviserOptions;
use App\Sections\CopyOffer;
use App\Setup\SyncSections;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sections of one school year, chosen on the screen.
 *
 * Setup lets this step be skipped, so without this screen a school that
 * skipped it would have no way to ever add one. It is the same job as the
 * setup step and shares its writing, so the two cannot drift apart.
 *
 * It opens on the running year. The upcoming year can be prepared here
 * before it starts, and a closed year is shown as it was, unchangeable.
 *
 * Each section can have an adviser, picked from the school's staff. A closed
 * year shows the adviser it had.
 *
 * An upcoming year with no sections yet is offered the running year's, to
 * save as they are or trim first.
 */
class SectionController extends Controller
{
    public function __construct(
        private readonly SyncSections $sync,
        private readonly ShownSchoolYear $shownYear,
    ) {}

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->shownYear->for($school, $request->integer('year'));

        [$inUse, $archived] = $school->gradeLevels()->inTeachingOrder()->with('levelCategory')->get()
            ->partition(fn (GradeLevel $level) => $level->isInUse());

        // In the order they were made. Sections have no order of their own.
        $sections = $schoolYear === null ? collect() : $schoolYear->sections()->with('adviser')->orderBy('id')->get();

        return Inertia::render('School/Sections', [
            'schoolYear' => $schoolYear === null ? null : [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
                'status' => $schoolYear->status->value,
                'statusLabel' => $schoolYear->status->label(),
                'allowsChanges' => $schoolYear->allowsChanges(),
            ],

            // The status rides in the name, so the shared picker shows it as is.
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => [
                    'id' => $year->id,
                    'name' => "{$year->name} ({$year->status->label()})",
                ])
                ->values(),

            /*
             * Only levels in use are offered, and only their sections are
             * editable. A section under an archived level is sent apart, to
             * be shown and never posted back, so the writer leaves it alone.
             */
            'gradeLevels' => $inUse
                ->map(fn (GradeLevel $level) => ['id' => $level->id, 'name' => $level->name])
                ->values(),
            'sections' => $sections->whereIn('grade_level_id', $inUse->modelKeys())
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'grade_level_id' => $section->grade_level_id,
                    'name' => $section->name,
                    'adviser' => AdviserOptions::describe($section->adviser),
                    'seats' => $section->seats,
                ])
                ->values(),
            'archivedSections' => $this->archivedSections($archived, $sections),

            // Who can be picked. A section's own adviser rides on the section.
            'advisers' => AdviserOptions::for($school),

            // Only an empty upcoming year is offered the running year's sections.
            'copyOffer' => CopyOffer::for($school, $schoolYear),

            // Sent back on save, so a page left open while the sections changed elsewhere is refused.
            'sectionsVersion' => $schoolYear === null ? null : $this->sync->version($schoolYear),

            'saveUrl' => $schoolYear === null ? null : route('school.sections.update', $schoolYear),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function update(SaveSectionsRequest $request, SchoolYear $schoolYear): RedirectResponse
    {
        $this->sync->sync(
            app(CurrentSchool::class)->getOrFail(),
            $schoolYear,
            $request->validated('sections'),
            $request->validated('grade_level_ids'),
            $request->validated('sections_version'),
        );

        return back()->with('status', "Your sections for {$schoolYear->name} have been saved.");
    }

    /**
     * The year's sections under archived levels, each level with its own,
     * in grade order. A level with none in this year is left out.
     *
     * @param  Collection<int, GradeLevel>  $archived
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, array{id: int, name: string, sections: Collection<int, array{id: int, name: string, adviser: array{id: int, name: string, deactivated: bool}|null, seats: int|null}>}>
     */
    private function archivedSections(Collection $archived, Collection $sections): Collection
    {
        $byLevel = $sections->groupBy('grade_level_id');

        return $archived
            ->filter(fn (GradeLevel $level) => $byLevel->has($level->id))
            ->map(fn (GradeLevel $level) => [
                'id' => $level->id,
                'name' => $level->name,
                'sections' => $byLevel->get($level->id)
                    ->map(fn (Section $section) => [
                        'id' => $section->id,
                        'name' => $section->name,
                        'adviser' => AdviserOptions::describe($section->adviser),
                        'seats' => $section->seats,
                    ])
                    ->values(),
            ])
            ->values();
    }
}
