<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment of one charge: Tuition's share of Q1, due on its date.
 *
 * The name and due date are copies of the plan's payment, so changing next
 * year's dates never moves this year's. paid_centavos is for payments to
 * write once they exist.
 */
#[Fillable([
    'school_id', 'student_charge_id', 'plan_payment_id', 'name', 'due_on', 'position',
    'amount_centavos', 'paid_centavos',
])]
class StudentInstallment extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'position' => 'integer',
            'amount_centavos' => 'integer',
            'paid_centavos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StudentCharge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(StudentCharge::class, 'student_charge_id');
    }
}
