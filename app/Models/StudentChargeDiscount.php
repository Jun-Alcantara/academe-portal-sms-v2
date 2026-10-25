<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one discount took off one charge, as ApplyDiscounts worked it out.
 * Kept after the discount is removed, as the record of what it had taken.
 */
#[Fillable(['school_id', 'student_charge_id', 'student_discount_id', 'amount_centavos'])]
class StudentChargeDiscount extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount_centavos' => 'integer'];
    }

    /**
     * @return BelongsTo<StudentCharge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(StudentCharge::class, 'student_charge_id');
    }

    /**
     * @return BelongsTo<StudentDiscount, $this>
     */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(StudentDiscount::class, 'student_discount_id');
    }
}
