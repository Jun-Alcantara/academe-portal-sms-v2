<?php

namespace Database\Factories;

use App\Models\Term;
use App\Models\TermSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    protected $model = Term::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $termSet = TermSet::factory();

        return [
            'term_set_id' => $termSet,
            'school_id' => fn (array $attributes) => TermSet::find($attributes['term_set_id'])?->school_id,
            'name' => 'Q1',
            'position' => 0,
        ];
    }
}
