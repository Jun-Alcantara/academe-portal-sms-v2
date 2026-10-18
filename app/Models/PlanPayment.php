<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One payment inside a payment plan, e.g. "Q1". A name and a place in the
 * order, nothing else — when it falls due belongs to the school year.
 *
 * The first payment is not special. "Upon enrollment" is only the name
 * schools tend to give it.
 */
#[Fillable(['school_id', 'payment_plan_id', 'name', 'position'])]
class PlanPayment extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return BelongsTo<PaymentPlan, $this>
     */
    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class);
    }

    /**
     * @return HasMany<SchoolYearPlanPayment, $this>
     */
    public function dueDates(): HasMany
    {
        return $this->hasMany(SchoolYearPlanPayment::class);
    }
}
