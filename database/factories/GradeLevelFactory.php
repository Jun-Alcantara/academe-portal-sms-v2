<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\LevelCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeLevel>
 */
class GradeLevelFactory extends Factory
{
    protected $model = GradeLevel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level_category_id' => LevelCategory::factory(),
            'school_id' => fn (array $attributes) => LevelCategory::find($attributes['level_category_id'])?->school_id,
            'name' => 'Grade 1',
            'position' => 0,
        ];
    }

    /** Already archived, as a level the school stopped teaching would be. */
    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }
}
