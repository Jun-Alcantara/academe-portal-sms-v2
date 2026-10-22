<?php

namespace App\SchoolYears;

use App\Models\SchoolYear;
use RuntimeException;

/**
 * A school year that has started but holds no record of the term sets it
 * started with.
 *
 * Every year is recorded the moment it starts (see RecordTermSets), so this
 * means something wrote around that. It is thrown rather than read as "no
 * terms", because a year saved against an empty list of terms would lose
 * every date it had.
 */
class MissingTermSetRecord extends RuntimeException
{
    public static function for(SchoolYear $schoolYear): self
    {
        return new self("School year {$schoolYear->id} ({$schoolYear->name}) has started but has no record of its term sets.");
    }
}
