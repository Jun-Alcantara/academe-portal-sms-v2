<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One section of one grade level in one school year, e.g. "Grade 7 - Rizal".
 *
 * Tied to the school year as well as the grade level, so next year's section
 * of the same name is a different record and this year's keeps its own
 * adviser and student list for good.
 */
#[Fillable(['school_id', 'school_year_id', 'grade_level_id', 'name', 'adviser_id', 'seats'])]
class Section extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * Seats is how many students the section is meant to hold, or null for
     * no limit. A full section only warns when enrolling.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seats' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * The staff member advising this section this year, if any.
     *
     * Null until one is picked on the Sections screen. Setup never asks.
     * The person may have been deactivated since, and the section still
     * names them, so a past year keeps saying who advised it.
     *
     * @return BelongsTo<User, $this>
     */
    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }

    /**
     * The students placed in this section this year. Only an enrolled
     * student has a section: cancelling an enrollment clears it.
     *
     * @return HasMany<StudentYear, $this>
     */
    public function studentYears(): HasMany
    {
        return $this->hasMany(StudentYear::class);
    }
}
