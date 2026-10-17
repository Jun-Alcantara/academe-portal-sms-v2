<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use App\Models\SchoolYearTerm;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolYearTerm>
 */
class SchoolYearTermFactory extends Factory
{
    protected $model = SchoolYearTerm::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_year_id' => SchoolYear::factory(),
            'term_id' => Term::factory(),
            'school_id' => fn (array $attributes) => SchoolYear::find($attributes['school_year_id'])?->school_id,
            'starts_on' => '2026-06-01',
            'ends_on' => '2026-08-31',
        ];
    }
}
