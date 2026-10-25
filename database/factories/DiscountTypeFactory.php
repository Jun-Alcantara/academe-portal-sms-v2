<?php

namespace Database\Factories;

use App\Enums\DiscountKind;
use App\Models\DiscountType;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountType>
 */
class DiscountTypeFactory extends Factory
{
    protected $model = DiscountType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Sibling discount',
            'kind' => DiscountKind::Percentage,
            'amount' => 10_00,
            'position' => 0,
        ];
    }

    /** A fixed sum off, in centavos. */
    public function fixed(int $centavos): static
    {
        return $this->state(['kind' => DiscountKind::Fixed, 'amount' => $centavos]);
    }
}
