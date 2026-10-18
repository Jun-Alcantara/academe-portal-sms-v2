<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The day one payment of one plan falls due in one school year.
 *
 * This is where due dates live, never on the payment itself: a plan is named
 * once and reused every year, and only its dates change. A plan reused for
 * five years with its dates baked in is wrong for four of them.
 *
 * A missing row is a date nobody has filled in yet, not an error.
 */
#[Fillable(['school_id', 'school_year_id', 'plan_payment_id', 'due_on'])]
class SchoolYearPlanPayment extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<PlanPayment, $this>
     */
    public function planPayment(): BelongsTo
    {
        return $this->belongsTo(PlanPayment::class);
    }
}
