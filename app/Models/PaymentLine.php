<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One installment a payment went to, and how much.
 *
 * The label is a copy of what the installment read as when it was paid.
 * The installment itself can go, when a voided payment's enrollment is
 * cancelled, and the line still says what it was.
 */
#[Fillable(['school_id', 'payment_id', 'student_installment_id', 'label', 'amount_centavos'])]
class PaymentLine extends Model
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
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<StudentInstallment, $this>
     */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(StudentInstallment::class, 'student_installment_id');
    }
}
