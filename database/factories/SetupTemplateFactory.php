<?php

namespace Database\Factories;

use App\Models\SetupTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SetupTemplate>
 */
class SetupTemplateFactory extends Factory
{
    protected $model = SetupTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'position' => 0,
        ];
    }
}
