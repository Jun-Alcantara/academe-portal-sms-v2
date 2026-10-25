<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\GradeLevel;
use App\Models\Student;
use App\Models\StudentYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A yearly record for a student, in the year their number was counted in,
 * waiting to be enrolled. Pass a grade level of the student's school.
 *
 * @extends Factory<StudentYear>
 */
class StudentYearFactory extends Factory
{
    protected $model = StudentYear::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'school_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_id,
            'school_year_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_year_id,
            'grade_level_id' => fn (array $attributes) => GradeLevel::query()
                ->where('school_id', $attributes['school_id'])
                ->value('id'),
            'section_id' => null,
            'payment_plan_id' => null,
            'status' => StudentStatus::PendingEnrollment,
        ];
    }
}
