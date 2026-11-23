<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One thing every grade level of an education level pays for. The same
 * shape as FeeScheduleItem, which is what it is copied into.
 */
#[Fillable(['school_id', 'level_fee_schedule_id', 'fee_item_id', 'fee_item_option_id', 'paid_upon_enrollment'])]
class LevelFeeScheduleItem extends Model
{
    use BelongsToSchool;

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
     * @return BelongsTo<LevelFeeSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(LevelFeeSchedule::class, 'level_fee_schedule_id');
    }

    /**
     * @return HasMany<LevelFeeSchedulePrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(LevelFeeSchedulePrice::class);
    }
}
