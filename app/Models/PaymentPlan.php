<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A way a family can pay — Cash, Quarterly, Monthly — and the payments it
 * splits into.
 *
 * Named once and reused every school year. It carries no dates: only a
 * payment's due date changes from year to year, and those live on
 * SchoolYearPlanPayment.
 *
 * Plans are not arranged by hand — they read A to Z. The payments inside
 * one are a sequence and do keep the order they were written in.
 *
 * Hidden rather than deleted when something relies on it, the same as
 * FeeItem — see the note there.
 */
#[Fillable(['school_id', 'name', 'hidden_at'])]
class PaymentPlan extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    /**
     * @return HasMany<PlanPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(PlanPayment::class)->orderBy('position');
    }

    /**
     * The plans a school can still choose — everything not hidden.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInUse(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }
}
