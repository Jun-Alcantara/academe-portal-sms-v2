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
 * check. See the school_years migration.
 */
#[Fillable(['school_id', 'name', 'starts_on', 'ends_on', 'status', 'admission_open'])]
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
            'admission_open' => 'boolean',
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
     * When each payment of each plan falls due in this year.
     *
     * A payment with no row here is one nobody has filled in yet, which is
     * what makes a year unfinished rather than wrong.
     *
     * @return HasMany<SchoolYearPlanPayment, $this>
     */
    public function planPayments(): HasMany
    {
        return $this->hasMany(SchoolYearPlanPayment::class);
    }

    /**
     * The price list for each grade level in this year.
     *
     * A grade level with no row here has not been priced yet. That is a
     * plain fact about an unfinished year, not an error. Enrollment is
     * where it will start to matter.
     *
     * @return HasMany<FeeSchedule, $this>
     */
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(FeeSchedule::class);
    }

    /**
     * What each education level charges all of its grade levels this
     * year. Only the schedule of fees screen reads these; see LevelFees.
     *
     * @return HasMany<LevelFeeSchedule, $this>
     */
    public function levelFeeSchedules(): HasMany
    {
        return $this->hasMany(LevelFeeSchedule::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * The term set each grade level group followed in this year, written
     * down when the year started. Empty for a year that has not started,
     * which follows the groups as they are now.
     *
     * @return HasMany<SchoolYearLevelCategory, $this>
     */
    public function levelCategoryTermSets(): HasMany
    {
        return $this->hasMany(SchoolYearLevelCategory::class);
    }

    /**
     * Whether the year is running or has closed. From then on its term sets
     * are the ones recorded for it, not whatever the groups say today.
     */
    public function hasStarted(): bool
    {
        return $this->status !== SchoolYearStatus::Upcoming;
    }

    /**
     * Whether anything may still be written to this year: true until it
     * closes. See SchoolYearStatus::allowsChanges.
     */
    public function allowsChanges(): bool
    {
        return $this->status->allowsChanges();
    }

    /**
     * The year the school year starts in, which names its reference and
     * student numbers: 2026 for 2026-2027.
     */
    public function startYear(): int
    {
        return (int) $this->starts_on->format('Y');
    }

    /**
     * Years taking applications. A closed year never is: closing turns
     * admission off, and this asks again in case anything ever forgot.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTakingApplications(Builder $query): void
    {
        $query->where('admission_open', true)->where('status', '!=', SchoolYearStatus::Closed);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', SchoolYearStatus::Active);
    }
}
