<?php

namespace App\Models;

use App\Enums\SchoolYearStatus;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One school year, with its own start and end dates and the dates its terms
 * run on.
 *
 * A school has only one active year at a time. That is kept by a unique index
 * in the database rather than by everything that writes here remembering to
 * check — see the school_years migration.
 */
#[Fillable(['school_id', 'name', 'starts_on', 'ends_on', 'status'])]
class SchoolYear extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => SchoolYearStatus::class,
        ];
    }

    /**
     * @return HasMany<SchoolYearTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(SchoolYearTerm::class);
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', SchoolYearStatus::Active);
    }
}
