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
 * One grade level a school teaches, e.g. "Grade 7".
 */
#[Fillable(['school_id', 'level_category_id', 'name', 'position'])]
class GradeLevel extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return BelongsTo<LevelCategory, $this>
     */
    public function levelCategory(): BelongsTo
    {
        return $this->belongsTo(LevelCategory::class);
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /**
     * Every grade level the school teaches, lowest to highest.
     *
     * Categories in their order, then the levels inside each in theirs. This
     * single sequence is the whole of what the system knows about how grades
     * follow one another — there is no "next level" column, by design, so
     * that reordering the lists is the only thing anyone has to keep right.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInTeachingOrder(Builder $query): void
    {
        $query->select('grade_levels.*')
            ->join('level_categories', 'level_categories.id', '=', 'grade_levels.level_category_id')
            ->orderBy('level_categories.position')
            ->orderBy('grade_levels.position');
    }

    /**
     * The grade level a student moves up to after this one, or null if this
     * is the last one — where students graduate.
     *
     * Crosses categories: the level after the last Elementary one is the
     * first High School one.
     */
    public function next(): ?self
    {
        $ordered = static::query()->inTeachingOrder()->get();
        $index = $ordered->search(fn (self $level) => $level->is($this));

        return $index === false ? null : $ordered->get($index + 1);
    }
}
