<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one thing on a grade level's list costs on one payment plan, in
 * whole centavos.
 *
 * There being NO ROW is meaningful and ordinary: this grade level is not
 * charged for that thing on that plan, such as Books monthly but not for cash.
 * It is not the same as a row holding zero, which means charged, and
 * charged nothing. Only rows that exist are added into a plan's total.
 */
#[Fillable(['school_id', 'fee_schedule_item_id', 'payment_plan_id', 'price_centavos'])]
class FeeSchedulePrice extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price_centavos' => 'integer'];
    }

    /**
     * @return BelongsTo<FeeScheduleItem, $this>
     */
    public function scheduleItem(): BelongsTo
    {
        return $this->belongsTo(FeeScheduleItem::class, 'fee_schedule_item_id');
    }

    /**
     * @return BelongsTo<PaymentPlan, $this>
     */
    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class);
    }
}
