<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subdomain' => Str::lower($this->faker->unique()->bothify('school-####')),
            'name' => $this->faker->company().' School',
            'prefix' => Str::upper($this->faker->lexify('??')),
            'logo_path' => 'school-logos/example.png',
            'status' => SchoolStatus::PendingSetup,
        ];
    }

    /**
     * A school that has finished its setup, so its staff reach the rest of
     * the system instead of being held on the setup screen.
     */
    public function active(): static
    {
        return $this->state(fn () => ['status' => SchoolStatus::Active]);
    }
}
