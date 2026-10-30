<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money a family paid at the counter, as the cashier recorded it: how much,
 * how it came (Cash, or one of the school's payment methods, and the
 * category that is), the school's invoice no., and which installments it
 * went to. The invoice no. is kept in `or_number`, the
 * name the paper had before invoices replaced official receipts in 2024.
 *
 * Never edited or deleted. Voiding gives back what it paid and keeps the
 * payment, marked with who voided it, when and why, so its invoice no.
 * stays taken. The category's and the method's names are copies, so
 * renaming either later never rewrites a payment already made.
 */
#[Fillable([
    'school_id', 'student_id', 'payment_category_id', 'category_name', 'payment_instruction_method_id', 'method_name',
    'or_number', 'reference_number',
    'amount_centavos', 'paid_on', 'recorded_by', 'voided_at', 'voided_by', 'void_reason',
])]
class Payment extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_centavos' => 'integer',
            'paid_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /** How it came, as the cashier picked it: the payment method, or Cash. */
    public function paidBy(): string
    {
        return $this->method_name ?? $this->category_name;
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<PaymentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PaymentCategory::class, 'payment_category_id');
    }

    /**
     * @return BelongsTo<PaymentInstructionMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentInstructionMethod::class, 'payment_instruction_method_id');
    }

    /**
     * What it paid, item by item.
     *
     * @return HasMany<PaymentLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PaymentLine::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
