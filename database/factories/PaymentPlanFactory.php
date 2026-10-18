<?php

namespace Database\Factories;

use App\Models\PaymentPlan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentPlan>
 */
class PaymentPlanFactory extends Factory
{
    protected $model = PaymentPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Quarterly',
        ];
    }

    /** Already hidden, as a plan something relied on would be. */
    public function hidden(): static
    {
        return $this->state(fn () => ['hidden_at' => now()]);
    }

    /**
     * A plan with its payments already named, which is how every real one
     * arrives — a plan with no payments is not a way to pay.
     *
     * @param  list<string>  $names
     */
    public function withPayments(array $names = ['Upon enrollment', 'Q1', 'Q2', 'Q3']): static
    {
        return $this->afterCreating(function (PaymentPlan $plan) use ($names) {
            foreach ($names as $position => $name) {
                $plan->payments()->create([
                    'school_id' => $plan->school_id,
                    'name' => $name,
                    'position' => $position,
                ]);
            }
        });
    }
}
