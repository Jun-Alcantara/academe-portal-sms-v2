<?php

namespace Database\Factories;

use App\Models\FeeSchedule;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeSchedule>
 */
class FeeScheduleFactory extends Factory
{
    protected $model = FeeSchedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_year_id' => SchoolYear::factory(),
            'grade_level_id' => GradeLevel::factory(),
        ];
    }
}
