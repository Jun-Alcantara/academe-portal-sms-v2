<?php

namespace App\Admission;

use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Validation\ValidationException;

/**
 * Hands out student numbers: "SJ-2026-0001", counting from 0001 again each
 * school year.
 *
 * The caller must hold a lock on the school year, so two approvals at once
 * take their numbers one after the other rather than the same one.
 *
 * The counter counts on from the highest one used this year, not from the
 * numbers themselves, because staff may correct a number by hand. A number
 * someone typed that happens to be next in line is stepped over.
 */
class StudentNumbers
{
    public const ERROR_KEY = 'decision';

    public const RAN_OUT = 'This school year has used all 9,999 student numbers, so no more applicants can be approved for it.';

    /**
     * @return array{0: int, 1: string} the counter taken, and the number
     *
     * @throws ValidationException when the year has no numbers left
     */
    public function next(School $school, SchoolYear $year): array
    {
        $sequence = (int) $school->students()->where('school_year_id', $year->id)->max('number_sequence');

        do {
            $sequence++;

            if ($sequence > Student::MAX_SEQUENCE) {
                throw ValidationException::withMessages([self::ERROR_KEY => self::RAN_OUT]);
            }

            $number = Student::numberFor($school, $year, $sequence);
        } while ($school->students()->where('student_number', $number)->exists());

        return [$sequence, $number];
    }
}
