<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * One record per school year the student takes part in. Status,
     * section, plan and fees all live there.
     *
     * @return HasMany<StudentYear, $this>
     */
    public function years(): HasMany
    {
        return $this->hasMany(StudentYear::class);
    }

    /**
     * Every payment recorded for the student, voided ones included. A payment
     * belongs to the student rather than to one year, because one payment
     * can clear last year's balance and this year's first installment.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Staff matching what was typed: each word against the names or the
     * student number, so "Juan Cruz" finds Juan dela Cruz.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';

            $query->where(fn (Builder $query) => $query
                ->where('students.student_number', 'like', $like)
                ->orWhere('students.first_name', 'like', $like)
                ->orWhere('students.middle_name', 'like', $like)
                ->orWhere('students.last_name', 'like', $like));
        }
    }

    /** "Santos, Juan Reyes": how a list of students is read and sorted. */
    public function sortName(): string
    {
        return trim("{$this->last_name}, {$this->first_name} {$this->middle_name}");
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
