<?php

namespace Database\Factories;

use App\Enums\SchoolYearStatus;
use App\Models\School;
use App\Models\SchoolYear;
use App\SchoolYears\RecordTermSets;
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

    /**
     * The running year. It records its groups' term sets as it is made, as
     * a year that really started would have.
     */
    public function active(): static
    {
        return $this->state(fn () => ['status' => SchoolYearStatus::Active])
            ->afterCreating(fn (SchoolYear $schoolYear) => $this->recordTermSets($schoolYear));
    }

    /** A year that has ended, with its term sets recorded the same way. */
    public function closed(): static
    {
        return $this->state(fn () => ['status' => SchoolYearStatus::Closed])
            ->afterCreating(fn (SchoolYear $schoolYear) => $this->recordTermSets($schoolYear));
    }

    private function recordTermSets(SchoolYear $schoolYear): void
    {
        app(RecordTermSets::class)->record($schoolYear->school, $schoolYear);
    }
}
