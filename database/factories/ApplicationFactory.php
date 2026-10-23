<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\StudentCategory;
use App\Models\Application;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_year_id' => fn (array $attributes) => SchoolYear::factory()->create(['school_id' => $attributes['school_id']])->id,
            'level_category_id' => fn (array $attributes) => LevelCategory::factory()->create(['school_id' => $attributes['school_id']])->id,
            'grade_level_id' => fn (array $attributes) => GradeLevel::factory()->create([
                'school_id' => $attributes['school_id'],
                'level_category_id' => $attributes['level_category_id'],
            ])->id,
            'payment_plan_id' => null,
            'reference' => fn () => 'AP-A2026-'.str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'sequence' => fn () => $this->faker->unique()->numberBetween(1, 99999),
            'status' => ApplicationStatus::Submitted,
            'student_category' => StudentCategory::NewStudent,
            'student_first_name' => $this->faker->firstName(),
            'student_last_name' => $this->faker->lastName(),
            'student_gender' => 'Female',
            'student_birthdate' => '2014-01-01',
            'guardian_first_name' => $this->faker->firstName(),
            'guardian_last_name' => $this->faker->lastName(),
            'guardian_email' => $this->faker->safeEmail(),
            'answers' => [],
        ];
    }
}
