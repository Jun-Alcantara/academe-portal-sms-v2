<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateSchoolYearRequest;
use App\Models\SchoolYear;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

/**
 * Step five: the school year, and the dates each of its terms runs on.
 *
 * Dates are asked for once per term of every term set the grade levels
 * actually use — a term set nothing points at is one nobody teaches in, so
 * the school is never asked to date it.
 *
 * The year is saved as upcoming and becomes active at the end of setup, with
 * the school itself. Making it active here would open a school that has not
 * finished being set up.
 */
class SchoolYearController extends SetupStepController
{
    protected function step(): SetupStep
    {
        return SetupStep::SchoolYear;
    }

    public function show(): Response
    {
        $school = $this->school();
        $schoolYear = $school->schoolYears()->with('terms')->first();
        $dates = $schoolYear?->terms->keyBy('term_id') ?? collect();

        return $this->render('SchoolYear', [
            'schoolYear' => $schoolYear === null ? null : [
                'name' => $schoolYear->name,
                'starts_on' => $schoolYear->starts_on->toDateString(),
                'ends_on' => $schoolYear->ends_on->toDateString(),
            ],
            'termSets' => $school->termsInUse()
                ->groupBy('term_set_id')
                ->map(fn ($terms, $termSetId) => [
                    'id' => $termSetId,
                    'name' => $school->termSets()->whereKey($termSetId)->value('name'),
                    'terms' => $terms->map(fn (Term $term) => [
                        'term_id' => $term->id,
                        'name' => $term->name,
                        'starts_on' => $dates->get($term->id)?->starts_on->toDateString(),
                        'ends_on' => $dates->get($term->id)?->ends_on->toDateString(),
                    ])->values()->all(),
                ])->values(),
        ]);
    }

    public function update(UpdateSchoolYearRequest $request): RedirectResponse
    {
        $school = $this->school();

        DB::transaction(function () use ($school, $request) {
            /*
             * Updated rather than replaced when the admin comes back to this
             * step, so the terms' dates keep their rows and a school year
             * does not acquire a second copy of itself.
             */
            $schoolYear = $school->schoolYears()->first() ?? new SchoolYear(['school_id' => $school->id]);

            $schoolYear->fill([
                'school_id' => $school->id,
                'name' => $request->validated('name'),
                'starts_on' => $request->validated('starts_on'),
                'ends_on' => $request->validated('ends_on'),
            ]);

            if (! $schoolYear->exists) {
                $schoolYear->status = SchoolYearStatus::Upcoming;
            }

            $schoolYear->save();

            foreach ($request->validated('terms') as $term) {
                $schoolYear->terms()->updateOrCreate(
                    ['term_id' => $term['term_id']],
                    [
                        'school_id' => $school->id,
                        'starts_on' => $term['starts_on'],
                        'ends_on' => $term['ends_on'],
                    ],
                );
            }

            /*
             * Dates left over from a term that has since been renamed away
             * or removed would otherwise sit here forever, unreachable and
             * wrong.
             */
            $schoolYear->terms()
                ->whereNotIn('term_id', array_column($request->validated('terms'), 'term_id'))
                ->delete();
        });

        return $this->continue();
    }
}
