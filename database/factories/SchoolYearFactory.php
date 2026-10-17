<?php

namespace Database\Factories;

use App\Enums\SchoolYearStatus;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolYear>
 */
class SchoolYearFactory extends Factory
{
    protected $model = SchoolYear::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => '2026-2027',
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-03-31',
            'status' => SchoolYearStatus::Upcoming,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => SchoolYearStatus::Active]);
    }
}
