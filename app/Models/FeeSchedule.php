<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One grade level's price list for one school year, which is what Philippine
 * schools call the schedule of fees, and what every screen here calls it.
 *
 * It holds nothing of its own. Which grade level, which year, and then the
 * list of things that level pays for hangs off it. There is at most one
 * per grade level per year, and the database holds that rule rather than
 * every writer remembering it.
 *
 * No total lives here. A plan's total is the sum of its prices, worked out
 * every time it is shown, because a stored total goes wrong the moment a price
 * under it changes, and nothing tells you it has.
 */
#[Fillable(['school_id', 'school_year_id', 'grade_level_id'])]
class FeeSchedule extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * What this grade level pays for: the rows of the table.
     *
     * @return HasMany<FeeScheduleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FeeScheduleItem::class);
    }
}
