<?php

namespace App\Sections;

use Illuminate\Support\Str;

/**
 * The form two section names are compared in, to tell whether one grade
 * level would end up with two sections of the same name.
 *
 * Case, accents and spaces at either end are ignored, because the database
 * ignores them too: MySQL's utf8mb4_unicode_ci treats "Rizal" and "Rizál" as
 * the same name, so its unique index on sections refuses the pair. Catching
 * that here turns it into a message instead of a failed save.
 */
class SectionNameKey
{
    /**
     * One key per grade level and name. Two sections clash when their keys
     * are equal.
     */
    public static function for(int|string|null $gradeLevelId, string $name): string
    {
        return ($gradeLevelId ?? '').'|'.mb_strtolower(trim(Str::ascii($name)));
    }
}
