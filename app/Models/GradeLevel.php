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
 *
 * Never deleted once setup is over, only archived, because sections, price
 * lists and past years point at it. An archived level, or any level in an
 * archived group, is not in use: nothing new is made for it and it is skipped
 * in the order of grades, while what already points at it still resolves.
 */
#[Fillable(['school_id', 'level_category_id', 'name', 'position', 'archived_at'])]
class GradeLevel extends Model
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
     * This level's price list in each school year that has one.
     *
     * @return HasMany<FeeSchedule, $this>
     */
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(FeeSchedule::class);
    }

    /**
     * Every grade level the school teaches, lowest to highest.
     *
     * Categories in their order, then the levels inside each in theirs. This
     * single sequence is the whole of what the system knows about how grades
     * follow one another. There is no "next level" column, by design, so
     * that reordering the lists is the only thing anyone has to keep right.
     *
     * Archived levels are included, so past records still find their place.
     * Ties on position fall back to id, so the order never depends on how the
     * database happens to return rows.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInTeachingOrder(Builder $query): void
    {
        $query->select('grade_levels.*')
            ->join('level_categories', 'level_categories.id', '=', 'grade_levels.level_category_id')
            ->orderBy('level_categories.position')
            ->orderBy('level_categories.id')
            ->orderBy('grade_levels.position')
            ->orderBy('grade_levels.id');
    }

    /**
     * The levels a school still teaches: neither the level nor its group is
     * archived.
     *
     * Asked for explicitly rather than applied as a global scope, for the
     * same reason as FeeItem::scopeInUse. Columns are qualified so this can
     * sit beside inTeachingOrder, which joins the groups' table.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInUse(Builder $query): void
    {
        $query->whereNull('grade_levels.archived_at')
            ->whereHas('levelCategory', fn (Builder $category) => $category->whereNull('level_categories.archived_at'));
    }

    /**
     * Whether the school still teaches this level, which needs its group to
     * be in use as well as the level itself.
     */
    public function isInUse(): bool
    {
        return $this->archived_at === null && $this->levelCategory->archived_at === null;
    }

    /**
     * The grade level a student moves up to after this one, or null if this
     * is the last one in use, where students graduate.
     *
     * Crosses categories: the level after the last Elementary one is the
     * first High School one. Archived levels are stepped over, and an
     * archived level still answers, with the first level in use after the
     * place it held.
     *
     * Only this level's own school is looked at. The school scope does that
     * while a school is current, but not in a job or a console command, where
     * the order would otherwise run on into another school's levels.
     */
    public function next(): ?self
    {
        $ordered = static::query()
            ->where('grade_levels.school_id', $this->school_id)
            ->inTeachingOrder()
            ->with('levelCategory')
            ->get();
        $index = $ordered->search(fn (self $level) => $level->is($this));

        if ($index === false) {
            return null;
        }

        return $ordered->slice($index + 1)->first(fn (self $level) => $level->isInUse());
    }

    /**
     * Whether students graduate from this level: it is the last one in use.
     */
    public function isGraduating(): bool
    {
        return $this->isInUse() && $this->next() === null;
    }
}
