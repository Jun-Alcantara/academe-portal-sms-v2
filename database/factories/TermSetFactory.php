<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\TermSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TermSet>
 */
class TermSetFactory extends Factory
{
    protected $model = TermSet::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Quarters',
            'position' => 0,
        ];
    }

    /**
     * A term set with its terms already named, which is how every real one
     * arrives — a term set with no terms cannot be moved past in setup.
     *
     * @param  list<string>  $names
     */
    public function withTerms(array $names = ['Q1', 'Q2', 'Q3', 'Q4']): static
    {
        return $this->afterCreating(function (TermSet $termSet) use ($names) {
            foreach ($names as $position => $name) {
                $termSet->terms()->create([
                    'school_id' => $termSet->school_id,
                    'name' => $name,
                    'position' => $position,
                ]);
            }
        });
    }
}
