<?php

namespace App\Enrollment;

use App\Enums\StudentStatus;
use App\Models\StudentYear;
use Illuminate\Validation\ValidationException;

/**
 * A yearly record read again under a lock, refused unless it is still where
 * the screen thought it was.
 *
 * Everything that changes an enrollment starts here, inside its
 * transaction, so two staff acting on one student at the same moment take
 * turns, and the second is told what the first did rather than doing it
 * again. A closed school year is refused too: its records are kept as they
 * ended.
 */
class LockStudentYear
{
    public const ERROR_KEY = 'enrollment';

    /**
     * @param  string  $otherwise  how the refusal ends, after the student's name: "is already enrolled for this school year."
     *
     * @throws ValidationException
     */
    public function hold(StudentYear $record, StudentStatus $expected, string $otherwise): StudentYear
    {
        $locked = StudentYear::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
        $locked->load(['student', 'schoolYear']);

        if (! $locked->schoolYear->allowsChanges()) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "{$locked->schoolYear->name} has closed, so its enrollments can no longer change.",
            ]);
        }

        if ($locked->status !== $expected) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "{$locked->student->fullName()} {$otherwise}",
            ]);
        }

        return $locked;
    }
}
