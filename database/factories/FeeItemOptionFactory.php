<?php

namespace Database\Factories;

use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeItemOption>
 */
class FeeItemOptionFactory extends Factory
{
    protected $model = FeeItemOption::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'fee_item_id' => FeeItem::factory(),
            'name' => 'Medium',
            // Whole centavos: PHP 550.00.
            'price_centavos' => 55000,
            'position' => 0,
        ];
    }
}
