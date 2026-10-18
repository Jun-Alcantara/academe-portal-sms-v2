<?php

namespace Database\Factories;

use App\Models\FeeItem;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeItem>
 */
class FeeItemFactory extends Factory
{
    protected $model = FeeItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Tuition',
            'paid_upon_enrollment' => false,
            'position' => 0,
        ];
    }

    /** Paid in full at enrollment rather than split across a plan. */
    public function paidUpfront(): static
    {
        return $this->state(fn () => ['paid_upon_enrollment' => true]);
    }

    /** Already hidden, as an item something relied on would be. */
    public function hidden(): static
    {
        return $this->state(fn () => ['hidden_at' => now()]);
    }

    /**
     * An item with its priced choices, the way a Uniform arrives.
     *
     * @param  array<string, int>  $options  Name to price in whole centavos.
     */
    public function withOptions(array $options = ['Small' => 50000, 'Medium' => 55000, 'Large' => 60000]): static
    {
        return $this->afterCreating(function (FeeItem $item) use ($options) {
            $position = 0;

            foreach ($options as $name => $price) {
                $item->options()->create([
                    'school_id' => $item->school_id,
                    'name' => $name,
                    'price_centavos' => $price,
                    'position' => $position++,
                ]);
            }
        });
    }
}
