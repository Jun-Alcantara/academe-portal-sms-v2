<?php

namespace Database\Factories;

use App\Models\FeeItem;
use App\Models\FeeSchedule;
use App\Models\FeeScheduleItem;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeScheduleItem>
 */
class FeeScheduleItemFactory extends Factory
{
    protected $model = FeeScheduleItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'fee_schedule_id' => FeeSchedule::factory(),
            'fee_item_id' => FeeItem::factory(),
            'fee_item_option_id' => null,
            'paid_upon_enrollment' => false,
        ];
    }

    /** Paid in full at enrollment rather than split across a plan. */
    public function paidUpfront(): static
    {
        return $this->state(fn () => ['paid_upon_enrollment' => true]);
    }
}
