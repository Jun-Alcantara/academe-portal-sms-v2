<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The term set one grade level group followed in one school year.
 *
 * Written when the year starts, and only added to afterwards (a group added
 * or restored while the year runs), never changed. That is what keeps a later
 * term set change out of a year that has already started. See RecordTermSets.
 *
 * A null term set is recorded too: a group with no terms is still a group the
 * year started with.
 */
#[Fillable(['school_id', 'school_year_id', 'level_category_id', 'term_set_id'])]
class SchoolYearLevelCategory extends Model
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
     * @return BelongsTo<LevelCategory, $this>
     */
    public function levelCategory(): BelongsTo
    {
        return $this->belongsTo(LevelCategory::class);
    }

    /**
     * @return BelongsTo<TermSet, $this>
     */
    public function termSet(): BelongsTo
    {
        return $this->belongsTo(TermSet::class);
    }
}
