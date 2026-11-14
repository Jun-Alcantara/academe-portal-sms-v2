<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What one education level fee costs on one payment plan, in whole
 * centavos. No row means not charged on that plan, as on a grade level.
 */
#[Fillable(['school_id', 'level_fee_schedule_item_id', 'payment_plan_id', 'price_centavos'])]
class LevelFeeSchedulePrice extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price_centavos' => 'integer'];
    }
}
