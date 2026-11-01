<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One fee item a student pays for in one school year, at the price their
 * grade level and plan had when they were enrolled.
 *
 * The name and price are copies, so next year's renamed item or new price
 * never rewrites this year's bill. What is left to pay after discounts is
 * not stored here: it is the sum of the installments, which is what payments
 * will be made against.
 *
 * An extra charge (is_extra) is one added during the year, for one student
 * or from a bulk charge: one installment, its own due date, never
 * discounted. Removed by mistake, it is stamped rather than deleted, and its
 * installment brought to nothing so it is no longer owed. See ExtraCharges.
 */
#[Fillable([
    'school_id', 'student_year_id', 'fee_item_id', 'fee_item_option_id',
    'name', 'option_name', 'price_centavos', 'paid_upon_enrollment',
    'is_extra', 'quantity', 'original_price_centavos', 'price_reason', 'bulk_charge_id', 'added_by',
    'removed_at', 'removed_by', 'removal_reason',
])]
class StudentCharge extends Model
{
    use BelongsToSchool;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_centavos' => 'integer',
            'paid_upon_enrollment' => 'boolean',
            'is_extra' => 'boolean',
            'quantity' => 'integer',
            'original_price_centavos' => 'integer',
            'removed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StudentYear, $this>
     */
    public function studentYear(): BelongsTo
    {
        return $this->belongsTo(StudentYear::class);
    }

    /**
     * @return HasMany<StudentInstallment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(StudentInstallment::class)->orderBy('position');
    }

    /**
     * What each discount took off this charge, removed discounts included.
     *
     * @return HasMany<StudentChargeDiscount, $this>
     */
    public function discountAmounts(): HasMany
    {
        return $this->hasMany(StudentChargeDiscount::class);
    }

    /**
     * @return BelongsTo<BulkCharge, $this>
     */
    public function bulkCharge(): BelongsTo
    {
        return $this->belongsTo(BulkCharge::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }

    /**
     * Only charges written at enrollment: the ones discounts reach.
     *
     * @param  Builder<StudentCharge>  $query
     */
    public function scopeFromEnrollment(Builder $query): void
    {
        $query->where('is_extra', false);
    }

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }

    /** "Uniform (Medium)", the name alone for an item without sizes, and "× 2" after it for more than one. */
    public function label(): string
    {
        $label = $this->option_name === null ? $this->name : "{$this->name} ({$this->option_name})";

        return $this->quantity > 1 ? "{$label} × {$this->quantity}" : $label;
    }
}
