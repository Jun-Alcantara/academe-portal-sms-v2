<?php

namespace Database\Factories;

use App\Models\FeeScheduleItem;
use App\Models\FeeSchedulePrice;
use App\Models\PaymentPlan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeSchedulePrice>
 */
class FeeSchedulePriceFactory extends Factory
{
    protected $model = FeeSchedulePrice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'fee_schedule_item_id' => FeeScheduleItem::factory(),
            'payment_plan_id' => PaymentPlan::factory(),
            // Whole centavos: PHP 19,000.00.
            'price_centavos' => 1900000,
        ];
    }
}
