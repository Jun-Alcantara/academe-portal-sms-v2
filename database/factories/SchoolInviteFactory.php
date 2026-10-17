<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolInvite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<SchoolInvite>
 */
class SchoolInviteFactory extends Factory
{
    protected $model = SchoolInvite::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'email' => $this->faker->unique()->safeEmail(),
            'token_hash' => Hash::make('a-token'),
            'expires_at' => now()->addDays((int) config('schools.invite_expires_after_days')),
            'accepted_at' => null,
        ];
    }

    /**
     * An invite whose window has closed.
     */
    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }

    /**
     * An invite somebody has already used.
     */
    public function accepted(): static
    {
        return $this->state(fn () => ['accepted_at' => now()]);
    }
}
