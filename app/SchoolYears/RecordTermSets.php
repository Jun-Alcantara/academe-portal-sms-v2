<?php

namespace App\SchoolYears;

use App\Models\LevelCategory;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\SchoolYearLevelCategory;

/**
 * Writes down which term set each grade level group follows in a school year,
 * at the moment the year starts.
 *
 * From then on the year reads its terms from this record rather than from the
 * groups, so changing a group's term set, or archiving a group, only reaches
 * years that have not started. See School::termsInUse.
 *
 * A record is only ever added to, never rewritten: a row already there is
 * left exactly as it is.
 */
class RecordTermSets
{
    /**
     * Record every group that counts for a year that is starting now: the
     * first year when setup finishes, or the next one when a year closes.
     * Called inside the transaction that starts it.
     */
    public function record(School $school, SchoolYear $schoolYear): void
    {
        $this->insertMissing($school, $schoolYear);
    }

    /**
     * Add the running year's record for a group added or restored while it
     * runs, so the year follows that group's term set straight away. Groups
     * already recorded keep the term set they started with.
     */
    public function addMissing(School $school): void
    {
        $running = $school->activeSchoolYear()->first();

        if ($running !== null) {
            $this->insertMissing($school, $running);
        }
    }

    private function insertMissing(School $school, SchoolYear $schoolYear): void
    {
        $now = now();

        $rows = $school->groupsCountingFor($schoolYear)
            ->map(fn (LevelCategory $group) => [
                'school_id' => $school->id,
                'school_year_id' => $schoolYear->id,
                'level_category_id' => $group->id,
                'term_set_id' => $group->term_set_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        // The unique index on (year, group) is what leaves existing rows alone.
        SchoolYearLevelCategory::query()->insertOrIgnore($rows);
    }
}
