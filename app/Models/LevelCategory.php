<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of grade levels that share a set of terms: Elementary, High
 * School, College. Shown to a school admin as a "grade level group"; called a
 * category here and in the decisions document.
 *
 * Its position, together with the positions of the grade levels inside it, is
 * what orders a school's grade levels from lowest to highest.
 *
 * Archived rather than deleted once setup is over. Archiving a group sets only
 * its own date and leaves its levels' dates alone, so restoring it brings back
 * exactly the levels it took away.
 */
#[Fillable(['school_id', 'term_set_id', 'name', 'position', 'archived_at'])]
class LevelCategory extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TermSet, $this>
     */
    public function termSet(): BelongsTo
    {
        return $this->belongsTo(TermSet::class);
    }

    /**
     * Every level in the group, archived ones included, in order.
     *
     * @return HasMany<GradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The groups a school still uses: everything not archived. Asked for
     * explicitly, as on GradeLevel.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInUse(Builder $query): void
    {
        $query->whereNull('level_categories.archived_at');
    }
}
