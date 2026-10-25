<?php

namespace App\Models;

use App\Enums\StudentStatus;
use App\Tenancy\BelongsToSchool;
use Database\Factories\StudentYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * One student in one school year: the yearly record.
 *
 * The student is made once; each year they take part in gets one of these,
 * with that year's grade level, section, payment plan, status and fees.
 * Approving an application makes the first, as Pending enrollment.
 *
 * The status is never set directly. changeStatus() writes the history row
 * in the same breath, so no status is ever changed without a trace.
 */
#[Fillable(['school_id', 'student_id', 'school_year_id', 'grade_level_id', 'section_id', 'payment_plan_id', 'status'])]
class StudentYear extends Model
{
    /** @use HasFactory<StudentYearFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => StudentStatus::class];
    }

    /**
     * Moves the record to a new status and writes the history entry for it.
     * The caller holds the transaction, so the two never come apart.
     */
    public function changeStatus(StudentStatus $to, User $by, ?string $reason = null, ?string $note = null): void
    {
        $from = $this->exists ? $this->getOriginal('status') : null;

        $this->status = $to;
        $this->save();

        $this->statusChanges()->create([
            'school_id' => $this->school_id,
            'from_status' => $from instanceof StudentStatus ? $from->value : $from,
            'to_status' => $to->value,
            'reason' => $reason,
            'note' => $note,
            'changed_by' => $by->id,
            'changed_at' => now(),
        ]);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<PaymentPlan, $this>
     */
    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class);
    }

    /**
     * Every status the record has passed through, newest first.
     *
     * @return HasMany<StudentStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(StudentStatusChange::class)->latest('changed_at')->latest('id');
    }

    /**
     * What the student owes this year, one row per fee item.
     *
     * @return HasMany<StudentCharge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(StudentCharge::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasManyThrough<StudentInstallment, StudentCharge, $this>
     */
    public function installments(): HasManyThrough
    {
        return $this->hasManyThrough(StudentInstallment::class, StudentCharge::class);
    }

    /**
     * Every discount ever given for this year, removed ones included.
     *
     * @return HasMany<StudentDiscount, $this>
     */
    public function discounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class)->orderBy('given_at')->orderBy('id');
    }

    /**
     * The discounts the student holds now.
     *
     * @return HasMany<StudentDiscount, $this>
     */
    public function activeDiscounts(): HasMany
    {
        return $this->discounts()->whereNull('removed_at');
    }

    /**
     * Whether anything has been paid towards this year. Nothing records
     * payments yet, so this is false today; the rules that ask it are
     * already asking the right question for when payments arrive.
     */
    public function hasPayments(): bool
    {
        return $this->installments()->where('paid_centavos', '>', 0)->exists();
    }
}
