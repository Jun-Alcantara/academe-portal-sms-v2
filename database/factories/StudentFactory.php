<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequence = $this->faker->unique()->numberBetween(1, Student::MAX_SEQUENCE);

        return [
            'school_year_id' => SchoolYear::factory(),
            'school_id' => fn (array $attributes) => SchoolYear::find($attributes['school_year_id'])?->school_id,
            'application_id' => null,
            'number_sequence' => $sequence,
            'student_number' => fn (array $attributes) => Student::numberFor(
                SchoolYear::find($attributes['school_year_id'])->school,
                SchoolYear::find($attributes['school_year_id']),
                $sequence,
            ),
            'first_name' => $this->faker->firstName(),
            'middle_name' => null,
            'last_name' => $this->faker->lastName(),
            'gender' => $this->faker->randomElement(['Male', 'Female']),
            'birthdate' => $this->faker->dateTimeBetween('-15 years', '-5 years')->format('Y-m-d'),
        ];
    }
}
