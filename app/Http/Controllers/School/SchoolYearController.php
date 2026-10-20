<?php

namespace App\Http\Controllers\School;

use App\Enums\SchoolYearStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\SaveSchoolYearRequest;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Term;
use App\SchoolYears\CloseSchoolYear;
use App\SchoolYears\SaveSchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A school's school years, after setup has finished.
 *
 * The setup wizard creates the first one and nothing else ever could. This is
 * where a school adds next year, corrects one whose dates were typed wrong,
 * and closes the one that has ended.
 *
 * A school always has exactly one running school year: only one year can be
 * planned ahead, closing hands over to it automatically, and closing is
 * refused when there is nothing to hand over to.
 */
class SchoolYearController extends Controller
{
    public function __construct(
        private readonly SaveSchoolYear $saver,
        private readonly CloseSchoolYear $closer,
    ) {}

    public function index(): Response
    {
        $school = $this->school();
        $termsInUse = $school->termsInUse();

        return Inertia::render('School/SchoolYears/Index', [
            'schoolYears' => $school->schoolYears()
                ->with('terms')
                ->withCount(['sections', 'planPayments'])
                ->orderByDesc('starts_on')
                ->get()
                ->map(fn (SchoolYear $schoolYear) => $this->asRow($schoolYear, $termsInUse->count()))
                ->values(),

            // What a year has to answer for, so the form can ask once per term.
            'termSets' => $this->termSets($school, $termsInUse),

            /*
             * The menu hides what cannot be done, but the server is what
             * decides. See SaveSchoolYearRequest.
             */
            'canAddSchoolYear' => ! $school->schoolYears()
                ->where('status', SchoolYearStatus::Upcoming)
                ->exists(),

            'storeUrl' => route('school.school_years.store'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(SaveSchoolYearRequest $request): RedirectResponse
    {
        $schoolYear = $this->saver->save($this->school(), null, $request->validated());

        return back()->with('status', "{$schoolYear->name} has been added, and will start when this year closes.");
    }

    /**
     * Correct a year that has not closed.
     *
     * The active year is editable as well as the upcoming one: a school's
     * calendar really does move mid-year, and a date typed wrong in the
     * running year would otherwise be permanent.
     */
    public function update(SaveSchoolYearRequest $request, SchoolYear $schoolYear): RedirectResponse
    {
        abort_if($schoolYear->status === SchoolYearStatus::Closed, 403, 'A closed school year cannot be changed.');

        $this->saver->save($this->school(), $schoolYear, $request->validated());

        return back()->with('status', "{$schoolYear->name} has been updated.");
    }

    /**
     * Close the running year and hand over to the one waiting.
     *
     * Refused when nothing is waiting. The screen already hides the button in
     * that case; a request aimed straight at this address has to take the
     * same path, or the rule is a courtesy rather than a rule.
     */
    public function close(SchoolYear $schoolYear): RedirectResponse
    {
        $school = $this->school();

        abort_if($schoolYear->status !== SchoolYearStatus::Active, 403, 'Only the running school year can be closed.');

        $closed = $schoolYear->name;
        $started = $this->closer->close($school, $schoolYear);

        if ($started === null) {
            return back()->withErrors([
                'close' => 'Add next school year before closing this one, so your school is never left without one running.',
            ]);
        }

        return back()->with('status', "{$closed} is closed. {$started->name} is now your school year.");
    }

    /**
     * Remove an upcoming year added by mistake.
     *
     * Whatever hangs off it goes with it, and the screen has already said what
     * that is and how many. Only an upcoming year can go: an active one is
     * what the school is running on, and a closed one is settled for good.
     */
    public function destroy(SchoolYear $schoolYear): RedirectResponse
    {
        abort_if(
            $schoolYear->status !== SchoolYearStatus::Upcoming,
            403,
            'Only a school year that has not started can be removed.',
        );

        $name = $schoolYear->name;
        $schoolYear->delete();

        return back()->with('status', "{$name} has been removed.");
    }

    private function school(): School
    {
        return app(CurrentSchool::class)->getOrFail();
    }

    /**
     * One school year as the screen reads it.
     *
     * @return array<string, mixed>
     */
    private function asRow(SchoolYear $schoolYear, int $termsInUse): array
    {
        return [
            'id' => $schoolYear->id,
            'name' => $schoolYear->name,
            'starts_on' => $schoolYear->starts_on->toDateString(),
            'ends_on' => $schoolYear->ends_on->toDateString(),
            'status' => $schoolYear->status->value,
            'statusLabel' => $schoolYear->status->label(),

            /*
             * A year whose terms are not all dated yet is unfinished rather
             * than wrong. It was saved, it just cannot be taught from.
             */
            'isUnfinished' => $schoolYear->terms->count() < $termsInUse,

            // So removing one can say what relies on it, before it happens.
            'sectionCount' => $schoolYear->sections_count,
            'dueDateCount' => $schoolYear->plan_payments_count,

            'terms' => $schoolYear->terms->mapWithKeys(fn ($term) => [
                $term->term_id => [
                    'starts_on' => $term->starts_on->toDateString(),
                    'ends_on' => $term->ends_on->toDateString(),
                ],
            ]),

            'updateUrl' => route('school.school_years.update', $schoolYear),
            'closeUrl' => route('school.school_years.close', $schoolYear),
            'removeUrl' => route('school.school_years.destroy', $schoolYear),
        ];
    }

    /**
     * The terms a school year has to answer for, grouped by their set.
     *
     * @param  Collection<int, Term>  $termsInUse
     * @return Collection<int, array<string, mixed>>
     */
    private function termSets(School $school, $termsInUse)
    {
        return $termsInUse
            ->groupBy('term_set_id')
            ->map(fn ($terms, $termSetId) => [
                'id' => $termSetId,
                'name' => $school->termSets()->whereKey($termSetId)->value('name'),
                'terms' => $terms->map(fn (Term $term) => [
                    'term_id' => $term->id,
                    'name' => $term->name,
                ])->values()->all(),
            ])->values();
    }
}
