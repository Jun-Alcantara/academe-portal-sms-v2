<?php

namespace App\SchoolYears;

use App\Models\School;
use App\Models\SchoolYear;

/**
 * Which school year a screen shows: the one asked for in the address, or
 * the one the school is in now.
 *
 * Looked up through the school, so another school's year id finds nothing
 * and the screen quietly opens on this school's own year instead.
 *
 * Only the Sections screen uses this for now. The Fees screens still have
 * their own copies of the same rule.
 */
class ShownSchoolYear
{
    public function for(School $school, ?int $wanted): ?SchoolYear
    {
        if ($wanted !== null && $wanted !== 0) {
            $asked = $school->schoolYears()->find($wanted);

            if ($asked !== null) {
                return $asked;
            }
        }

        /*
         * The running year rather than the newest one: a school preparing
         * next year still spends most of its time in this one. The newest
         * year is only the fallback for a school between years.
         */
        return $school->activeSchoolYear
            ?? $school->schoolYears()->orderByDesc('starts_on')->first();
    }
}
