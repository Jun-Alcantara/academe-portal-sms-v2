<?php

namespace Database\Factories;

use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanPayment>
 */
class PlanPaymentFactory extends Factory
{
    protected $model = PlanPayment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'payment_plan_id' => PaymentPlan::factory(),
            'name' => 'Q1',
            'position' => 0,
        ];
    }
}
