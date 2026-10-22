<?php

namespace App\SchoolYears;

use App\Enums\SchoolYearStatus;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/**
 * Writes a school year and the dates its terms run on, as one picture rather
 * than a field at a time.
 *
 * Used by the school year step of setup and by the School years screen
 * afterwards. It is the same job in two places, so what a school year is
 * cannot drift apart between them.
 */
class SaveSchoolYear
{
    /**
     * @param  array{name: string, starts_on: string, ends_on: string, terms: list<array{term_id: int, starts_on: string, ends_on: string}>}  $input
     */
    public function save(School $school, ?SchoolYear $schoolYear, array $input): SchoolYear
    {
        return DB::transaction(function () use ($school, $schoolYear, $input) {
            $schoolYear ??= new SchoolYear;

            $schoolYear->fill([
                'school_id' => $school->id,
                'name' => $input['name'],
                'starts_on' => $input['starts_on'],
                'ends_on' => $input['ends_on'],
            ]);

            /*
             * A year being added is always upcoming. Only closing the running
             * year makes one active, and that is CloseSchoolYear's to do.
             * Writing a status here would be a second way to become active.
             */
            if (! $schoolYear->exists) {
                $schoolYear->status = SchoolYearStatus::Upcoming;
            }

            $schoolYear->save();

            foreach ($input['terms'] as $term) {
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
                ->whereNotIn('term_id', array_column($input['terms'], 'term_id'))
                ->delete();

            return $schoolYear;
        });
    }
}
