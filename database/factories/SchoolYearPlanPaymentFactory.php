<?php

namespace Database\Factories;

use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\SchoolYearPlanPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolYearPlanPayment>
 */
class SchoolYearPlanPaymentFactory extends Factory
{
    protected $model = SchoolYearPlanPayment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_year_id' => SchoolYear::factory(),
            'plan_payment_id' => PlanPayment::factory(),
            'due_on' => '2026-06-15',
        ];
    }
}
