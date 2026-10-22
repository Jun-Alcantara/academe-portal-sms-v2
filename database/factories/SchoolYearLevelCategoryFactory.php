<?php

namespace Database\Factories;

use App\Models\LevelCategory;
use App\Models\SchoolYear;
use App\Models\SchoolYearLevelCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolYearLevelCategory>
 */
class SchoolYearLevelCategoryFactory extends Factory
{
    protected $model = SchoolYearLevelCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_year_id' => SchoolYear::factory(),
            'level_category_id' => LevelCategory::factory(),
            'school_id' => fn (array $attributes) => SchoolYear::find($attributes['school_year_id'])?->school_id,
            'term_set_id' => fn (array $attributes) => LevelCategory::find($attributes['level_category_id'])?->term_set_id,
        ];
    }
}
