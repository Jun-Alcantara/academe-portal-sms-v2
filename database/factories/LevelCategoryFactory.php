<?php

namespace Database\Factories;

use App\Models\LevelCategory;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LevelCategory>
 */
class LevelCategoryFactory extends Factory
{
    protected $model = LevelCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'term_set_id' => null,
            'name' => 'Elementary',
            'position' => 0,
        ];
    }
}
