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

    /** Already archived, as a group the school stopped using would be. */
    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }
}
