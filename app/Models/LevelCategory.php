<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of grade levels that share a set of terms — Elementary, High
 * School, College. Shown to a school admin as a "grade level group"; called a
 * category here and in the decisions document.
 *
 * Its position, together with the positions of the grade levels inside it, is
 * what orders a school's grade levels from lowest to highest.
 */
#[Fillable(['school_id', 'term_set_id', 'name', 'position'])]
class LevelCategory extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return BelongsTo<TermSet, $this>
     */
    public function termSet(): BelongsTo
    {
        return $this->belongsTo(TermSet::class);
    }

    /**
     * @return HasMany<GradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class)->orderBy('position');
    }
}
