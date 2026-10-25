<?php

namespace Database\Factories;

use App\Enums\PaymentMethodCategory;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentInstructionMethod>
 */
class PaymentInstructionMethodFactory extends Factory
{
    protected $model = PaymentInstructionMethod::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'GCash',
            'category' => PaymentMethodCategory::EWallet,
            'account_number' => '09171234567',
            'account_name' => 'Juan Dela Cruz',
            'qr_path' => null,
            'position' => 0,
        ];
    }
}
