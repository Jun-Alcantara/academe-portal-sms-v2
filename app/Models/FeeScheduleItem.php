<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One thing a grade level pays for, in one school year.
 *
 * A row the school put there on purpose, not one implied by a price
 * existing. Nursery has no PE Uniform row at all; it does not have an
 * empty one. That is the whole reason this is a table — an item added
 * before anybody has priced it has to survive being saved.
 *
 * What it points at is either a fee item on its own, or one option of a
 * fee item. Uniform: Medium is a row separate from Uniform: Large,
 * because the two already cost different amounts before a grade level is
 * involved. An item with no options has fee_item_option_id null.
 *
 * Paid upon enrollment lives here, not on the fee item: Kinder may pay
 * its tuition in full at enrollment while Grade 7 spreads it across the
 * year. A row marked so is part of a plan's total and no part of its
 * installments.
 */
#[Fillable(['school_id', 'fee_schedule_id', 'fee_item_id', 'fee_item_option_id', 'paid_upon_enrollment'])]
class FeeScheduleItem extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_upon_enrollment' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<FeeSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(FeeSchedule::class, 'fee_schedule_id');
    }

    /**
     * @return BelongsTo<FeeItem, $this>
     */
    public function feeItem(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class);
    }

    /**
     * The priced choice this row is for, or null for an item on its own.
     *
     * @return BelongsTo<FeeItemOption, $this>
     */
    public function feeItemOption(): BelongsTo
    {
        return $this->belongsTo(FeeItemOption::class);
    }

    /**
     * What it costs on each payment plan. A plan with no row here is one
     * this grade level is not charged on — which is ordinary, not missing.
     *
     * @return HasMany<FeeSchedulePrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(FeeSchedulePrice::class);
    }
}
