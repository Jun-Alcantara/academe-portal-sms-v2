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
            /*
             * Made in the year's school, so a bare create() never writes a
             * row whose group belongs to a different school than its year.
             */
            'level_category_id' => fn (array $attributes) => LevelCategory::factory()->create([
                'school_id' => SchoolYear::find($attributes['school_year_id'])?->school_id,
            ])->id,
            'school_id' => fn (array $attributes) => SchoolYear::find($attributes['school_year_id'])?->school_id,
            'term_set_id' => fn (array $attributes) => LevelCategory::find($attributes['level_category_id'])?->term_set_id,
        ];
    }
}
