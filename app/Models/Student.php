<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A student of one school, with the number the school knows them by.
 *
 * Who the student is lives here; everything else the parent answered stays
 * on the application they came from.
 */
#[Fillable([
    'school_id', 'application_id', 'school_year_id', 'number_sequence', 'student_number',
    'first_name', 'middle_name', 'last_name', 'gender', 'birthdate',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * The counter has four digits, so a school year runs out after this many.
     */
    public const MAX_SEQUENCE = 9999;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'number_sequence' => 'integer',
        ];
    }

    /**
     * "SJ-2026-0001": the school prefix, the year the school year starts,
     * and the counter for that year.
     */
    public static function numberFor(School $school, SchoolYear $year, int $sequence): string
    {
        return sprintf('%s-%d-%04d', $school->prefix, $year->startYear(), $sequence);
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * The people looking after this student. A school reads guardians only
     * through here, one of its own students at a time, so it never learns
     * who else a guardian looks after.
     *
     * @return BelongsToMany<User, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardian_student', 'student_id', 'guardian_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
