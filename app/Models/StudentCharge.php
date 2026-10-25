<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
 */
#[Fillable([
    'school_id', 'student_year_id', 'fee_item_id', 'fee_item_option_id',
    'name', 'option_name', 'price_centavos', 'paid_upon_enrollment',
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

    /** "Uniform (Medium)", or the name alone for an item without sizes. */
    public function label(): string
    {
        return $this->option_name === null ? $this->name : "{$this->name} ({$this->option_name})";
    }
}
