<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The fees one education level (such as Elementary) charges every one of
 * its grade levels in one school year.
 *
 * Only the schedule of fees screen reads this. Saving it copies each row
 * into every grade level list in the education level, and those grade
 * level lists are what enrollment and admission read. See LevelFees.
 */
#[Fillable(['school_id', 'school_year_id', 'level_category_id'])]
class LevelFeeSchedule extends Model
{
    use BelongsToSchool;

    /**
     * @return BelongsTo<LevelCategory, $this>
     */
    public function levelCategory(): BelongsTo
    {
        return $this->belongsTo(LevelCategory::class);
    }

    /**
     * @return HasMany<LevelFeeScheduleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LevelFeeScheduleItem::class);
    }
}
