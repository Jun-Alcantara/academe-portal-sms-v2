<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named group of terms a school teaches in, such as "Quarters" holding Q1 to Q4,
 * or "Semesters" holding 1st Sem, 2nd Sem and Summer.
 *
 * Set up once and reused every school year. It carries no dates: only a
 * term's dates change from year to year, and those live on SchoolYearTerm.
 */
#[Fillable(['school_id', 'name', 'position'])]
class TermSet extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('position');
    }

    /**
     * @return HasMany<LevelCategory, $this>
     */
    public function levelCategories(): HasMany
    {
        return $this->hasMany(LevelCategory::class);
    }
}
